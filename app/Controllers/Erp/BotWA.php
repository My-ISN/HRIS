<?php

namespace App\Controllers\Erp;

use App\Models\UsersModel;
use App\Models\SystemModel;
use App\Libraries\WhatsAppEmotionDetector;
use App\Libraries\WhatsAppConversationState;
use App\Libraries\BotHandoffAntrean;
use App\Libraries\BalasanManusia;
use PDO;
use Exception;
use DateTime;
use stdClass;
use PDOException;
use Predis;

// Titik asal toko (Kantor Iskom) — SATU-SATUNYA sumber koordinat toko untuk bot.
// Alamat resmi: Jl. Bukti, Gang Kumpi 29 B, RT 11/01, Makasar, Kec. Makasar,
// Kota Jakarta Timur 13570. Koordinat ini dulu ditulis ulang di 3 tempat
// (share-location, alamat teks, konteks [Lokasi]) sehingga mudah lepas sinkron;
// sudah diverifikasi: titik ini jatuh di Gang Kumpi, RW 01, Makasar, Jakarta
// Timur — bukan di Halim.
const TOKO_LAT = -6.2664338;
const TOKO_LNG = 106.8758517;

class BotWA extends \App\Controllers\BaseController
{
    private function getCompanyId(): int
    {
        $session    = \Config\Services::session();
        $usession   = $session->get('sup_username');
        $UsersModel = new UsersModel();
        $user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        return ($user_info['user_type'] == 'company') ? (int)$user_info['user_id'] : (int)$user_info['company_id'];
    }

    private function loadConfig(int $company_id = 0): array
    {
        $db  = \Config\Database::connect();
        $row = $db->table('ci_bot_wa_config')->where('company_id', $company_id)->get()->getRowArray();
        if ($row && !empty($row['config_json'])) {
            $cfg = json_decode($row['config_json'], true);
            return $cfg ?? $this->defaultConfig();
        }
        return $this->defaultConfig();
    }

    private function saveConfig(array $cfg, int $company_id = 0): bool
    {
        $cfg['updated_at'] = date('Y-m-d H:i:s');
        $db   = \Config\Database::connect();
        $row  = $db->table('ci_bot_wa_config')->where('company_id', $company_id)->get()->getRowArray();
        $json = json_encode($cfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($row) {
            $result = $db->table('ci_bot_wa_config')->where('company_id', $company_id)->update(['config_json' => $json, 'updated_at' => date('Y-m-d H:i:s')]);
        } else {
            $result = $db->table('ci_bot_wa_config')->insert(['company_id' => $company_id, 'config_json' => $json, 'updated_at' => date('Y-m-d H:i:s')]);
        }

        // Sync ke bot_config.json agar webhook_wa.php bisa baca
        $botConfigPath = FCPATH . '../../bot/bot_config.json';
        if (is_writable(dirname($botConfigPath))) {
            file_put_contents($botConfigPath, $json);
        }

        return (bool) $result;
    }

    private function defaultConfig(): array
    {
        return [
            'bot_active' => false,
            'provider'   => 'groq',
            'providers'  => [
                'groq'     => ['api_key' => '', 'model' => 'llama-3.1-8b-instant', 'endpoint' => 'https://api.groq.com/openai/v1/chat/completions'],
                'openai'   => ['api_key' => '', 'model' => 'gpt-4o-mini',           'endpoint' => 'https://api.openai.com/v1/chat/completions'],
                'gemini'   => ['api_key' => '', 'model' => 'gemini-1.5-flash',      'endpoint' => 'https://generativelanguage.googleapis.com/v1/openai/chat/completions'],
                'deepseek'   => ['api_key' => '', 'model' => 'deepseek-chat',         'endpoint' => 'https://api.deepseek.com/v1/chat/completions'],
                'ninerouter' => ['api_key' => 'sk-f6c36293801b3be8-vsmqo7-68cffaee', 'model' => 'VISION_OCR', 'endpoint' => 'http://103.197.189.173:20129/v1/chat/completions'],
            ],
            'wablas_token'        => '',
            'wablas_url'          => 'https://sby.wablas.com',
            'wablas_number'       => '',
            'wa_provider'         => 'wablas',
            'fonnte_token'        => '',
            'wa_cloud_token'      => '',
            'wa_phone_number_id'  => '',
            'wa_verify_token'     => 'hris2024bot',
            'rental_admin_fee'    => 7000,
            'auto_ask_review'     => true,
            'review_url'          => 'https://share.google/VQyiuELggZAzZ8kJD',
            'updated_at'          => '',
        ];
    }

    public function index()
    {
        $session     = \Config\Services::session();
        $usession    = $session->get('sup_username');
        $UsersModel  = new UsersModel();
        $SystemModel = new SystemModel();

        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        if ($user_info['user_type'] !== 'company') {
            $session->setFlashdata('unauthorized_module', 'Akses ditolak.');
            return redirect()->to(site_url('erp/desk'));
        }

        $company_id = $this->getCompanyId();
        $xin_system = $SystemModel->where('setting_id', 1)->first();

        $data['title']           = 'WhatsApp Bot | ' . $xin_system['application_name'];
        $data['path_url']        = 'bot_wa';
        $data['breadcrumbs']     = 'WhatsApp Bot';
        $data['config']          = $this->loadConfig($company_id);
        $data['config_writable'] = true;
        $data['debug_path']      = 'DB: ci_bot_wa_config | company_id=' . $company_id;

        $data['subview'] = view('erp/bot/bot_wa', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function save()
    {
        $session    = \Config\Services::session();
        $usession   = $session->get('sup_username');
        $UsersModel = new UsersModel();

        if (!$session->has('sup_username')) {
            return $this->response->setJSON(['error' => 'Not logged in']);
        }
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        if ($user_info['user_type'] !== 'company') {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }

        $company_id = $this->getCompanyId();
        $request    = \Config\Services::request();
        $cfg        = $this->loadConfig($company_id);

        // Trial only
        if ($request->getPost('trial_only') === '1') {
            $cfg['trial_mode'] = $request->getPost('trial_mode') === '1';
            $numbersJson = $request->getPost('trial_numbers_json');
            if ($numbersJson !== null) {
                $numbers = json_decode($numbersJson, true);
                $cfg['trial_numbers'] = is_array($numbers) ? array_values(array_filter(array_map('trim', $numbers))) : [];
            }
            return $this->saveConfig($cfg, $company_id)
                ? $this->response->setJSON(['success' => true, 'message' => 'Trial config disimpan.'])
                : $this->response->setJSON(['error' => 'Gagal menyimpan.']);
        }

        // Blacklist only
        if ($request->getPost('blacklist_only') === '1') {
            $numbersJson = $request->getPost('blacklist_numbers_json');
            if ($numbersJson !== null) {
                $numbers = json_decode($numbersJson, true);
                $cfg['blacklist_numbers'] = is_array($numbers) ? array_values(array_filter(array_map('trim', $numbers))) : [];
            }
            return $this->saveConfig($cfg, $company_id)
                ? $this->response->setJSON(['success' => true, 'message' => 'Blacklist disimpan.'])
                : $this->response->setJSON(['error' => 'Gagal menyimpan.']);
        }

        // Prompt only
        if ($request->getPost('prompt_only') === '1') {
            $prompt = $request->getPost('system_prompt');
            if ($prompt !== null) $cfg['system_prompt'] = trim($prompt);
            return $this->saveConfig($cfg, $company_id)
                ? $this->response->setJSON(['success' => true, 'message' => 'System prompt disimpan.'])
                : $this->response->setJSON(['error' => 'Gagal menyimpan.']);
        }

        // Review settings only
        if ($request->getPost('review_only') === '1') {
            $cfg['auto_ask_review'] = $request->getPost('auto_ask_review') === '1';
            $reviewUrl = $request->getPost('review_url');
            if ($reviewUrl !== null) $cfg['review_url'] = trim($reviewUrl);
            return $this->saveConfig($cfg, $company_id)
                ? $this->response->setJSON(['success' => true, 'message' => 'Pengaturan review bot disimpan.'])
                : $this->response->setJSON(['error' => 'Gagal menyimpan.']);
        }

        // Full config
        $cfg['bot_active'] = $request->getPost('bot_active') === '1';
        $cfg['provider']   = $request->getPost('provider') ?? $cfg['provider'];

        foreach (['groq', 'openai', 'gemini', 'deepseek', 'ninerouter'] as $prov) {
            $key      = $request->getPost("api_key_{$prov}");
            $model    = $request->getPost("model_{$prov}");
            $endpoint = $request->getPost("endpoint_{$prov}");
            if ($key      !== null) $cfg['providers'][$prov]['api_key']  = trim($key);
            if ($model    !== null) $cfg['providers'][$prov]['model']    = trim($model);
            if ($endpoint !== null) $cfg['providers'][$prov]['endpoint'] = trim($endpoint);
        }

        $wToken = $request->getPost('wablas_token');
        $wUrl   = $request->getPost('wablas_url');
        $wNum   = $request->getPost('wablas_number');
        if ($wToken !== null) $cfg['wablas_token']  = trim($wToken);
        if ($wUrl   !== null) $cfg['wablas_url']    = trim($wUrl);
        if ($wNum   !== null) $cfg['wablas_number'] = trim($wNum);

        $waProvider = $request->getPost('wa_provider');
        if ($waProvider !== null) $cfg['wa_provider'] = trim($waProvider);

        $fonnteToken = $request->getPost('fonnte_token');
        if ($fonnteToken !== null) $cfg['fonnte_token'] = trim($fonnteToken);

        $waCloudToken = $request->getPost('wa_cloud_token');
        if ($waCloudToken !== null) $cfg['wa_cloud_token'] = trim($waCloudToken);

        $waPhoneId = $request->getPost('wa_phone_number_id');
        if ($waPhoneId !== null) $cfg['wa_phone_number_id'] = trim($waPhoneId);

        $waVerifyToken = $request->getPost('wa_verify_token');
        if ($waVerifyToken !== null) $cfg['wa_verify_token'] = trim($waVerifyToken);

        $autoAskReview = $request->getPost('auto_ask_review');
        if ($autoAskReview !== null) $cfg['auto_ask_review'] = ($autoAskReview === '1');
        $reviewUrl = $request->getPost('review_url');
        if ($reviewUrl !== null) $cfg['review_url'] = trim($reviewUrl);

        $prompt = $request->getPost('system_prompt');
        if ($prompt !== null) $cfg['system_prompt'] = trim($prompt);

        return $this->saveConfig($cfg, $company_id)
            ? $this->response->setJSON(['success' => true, 'message' => 'Konfigurasi disimpan.'])
            : $this->response->setJSON(['error' => 'Gagal menyimpan ke database.']);
    }

    public function savetrial()
    {
        $session    = \Config\Services::session();
        $usession   = $session->get('sup_username');
        $UsersModel = new UsersModel();

        if (!$session->has('sup_username')) {
            return $this->response->setJSON(['error' => 'Not logged in']);
        }
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        if ($user_info['user_type'] !== 'company') {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }

        $company_id  = $this->getCompanyId();
        $request     = \Config\Services::request();
        $cfg         = $this->loadConfig($company_id);

        $cfg['trial_mode'] = $request->getPost('trial_mode') === '1';
        $numbersJson = $request->getPost('trial_numbers_json');
        if ($numbersJson !== null) {
            $numbers = json_decode($numbersJson, true);
            $cfg['trial_numbers'] = is_array($numbers) ? array_values(array_filter(array_map('trim', $numbers))) : [];
        }

        return $this->saveConfig($cfg, $company_id)
            ? $this->response->setJSON(['success' => true, 'message' => 'Trial config disimpan.'])
            : $this->response->setJSON(['error' => 'Gagal menyimpan.']);
    }

    public function toggle()
    {
        $session    = \Config\Services::session();
        $usession   = $session->get('sup_username');
        $UsersModel = new UsersModel();

        if (!$session->has('sup_username')) {
            return $this->response->setJSON(['error' => 'Not logged in']);
        }
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        if ($user_info['user_type'] !== 'company') {
            return $this->response->setJSON(['error' => 'Unauthorized']);
        }

        $company_id        = $this->getCompanyId();
        $cfg               = $this->loadConfig($company_id);
        $cfg['bot_active'] = !$cfg['bot_active'];

        if ($this->saveConfig($cfg, $company_id)) {
            return $this->response->setJSON([
                'success'    => true,
                'bot_active' => $cfg['bot_active'],
                'message'    => $cfg['bot_active'] ? 'Bot dinyalakan ✅' : 'Bot dimatikan ❌',
            ]);
        }
        return $this->response->setJSON(['error' => 'Gagal toggle.']);
    }

    /**
     * Apakah nomor ini milik orang internal ISKOM (staf HR, admin, pemilik)?
     *
     * Sebab nyata (laporan 24 Okt 2026): staf yang membalas pesan absensi/evaluasi
     * HR (mis. Faishal 089673481398, Rafi 087820603550) tidak terdaftar di
     * $EXPENSE_PHONES, sehingga jatuh ke gerbang sewa dan disapa "Mau sewa laptop
     * buat pribadi atau perusahaan?". Nomor internal tidak boleh diperlakukan
     * sebagai calon penyewa: pesannya harus sampai ke alur AI/HR seperti biasa.
     *
     * Pencocokan memakai 9 digit terakhir supaya perbedaan format (08…, 628…,
     * +62…, spasi/strip) tidak membuat staf lolos dari pemeriksaan.
     */
    private function isStafInternalPhone($pdo, string $phone): bool
    {
        $digits = preg_replace('/\D/', '', $phone);
        if ($digits === '') {
            return false;
        }
        $suffix = substr($digits, -9);

        try {
            $stmt = $pdo->prepare(
                "SELECT contact_number FROM ci_erp_users
                  WHERE user_type IN ('staff', 'super_user', 'company')
                    AND contact_number IS NOT NULL AND contact_number <> ''"
            );
            $stmt->execute();
            foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $nomor) {
                $n = preg_replace('/\D/', '', (string) $nomor);
                if ($n !== '' && substr($n, -9) === $suffix) {
                    logIt("STAFF INTERNAL: phone=$phone cocok dengan nomor internal $nomor — gerbang sewa dilewati");
                    return true;
                }
            }
        } catch (\Exception $e) {
            logIt("STAFF CHECK ERROR: " . $e->getMessage());
        }

        return false;
    }

    public function webhook()
    {
        // Define global variables as local variables in this method
        $ADMIN_PHONES = array('6281210846420');
        $EXPENSE_PHONES = array();
        // Catatan: daftar aplikasi yang boleh di-install TIDAK disimpan sebagai
        // variabel tingkat berkas. Berkas ini dimuat CodeIgniter lewat include di
        // dalam sebuah method, sehingga variabel tingkat berkas hanya hidup di lingkup
        // method itu dan sudah HILANG sebelum webhook() berjalan. Itulah sebab nyata
        // "Undefined variable $ALLOWED_APPS" -> HTTP 500 (14 Okt 2026 13:29:23).
        // Karena itu daftarnya diambil dari fungsi daftarAplikasiDiizinkan().
        
        try {
            $pdo = connectDB();
            $GLOBALS['_bot_wa_pdo'] = $pdo;
        } catch (\Exception $e) {
            logIt("DATABASE CONNECTION ERROR in webhook: " . $e->getMessage());
            $this->response->setStatusCode(500);
            return $this->response->setJSON(['error' => 'Database connection failed']);
        }

        // ── Jaring pengaman satu pintu untuk seluruh alur webhook ───────────────
        // Sebab nyata (14 Okt 2026, 10 kejadian/24 jam): koneksi MySQL Hostinger
        // diputus setelah ~20 detik menganggur ("Lost connection ... Connection
        // reset by peer", galat 2013). Setiap penulisan basis data setelah panggilan
        // AI + kirim WA karena itu melempar PDOException. PDOException membawa kode
        // SQLSTATE berupa TEKS, sementara handler bawaan CodeIgniter menjalankan
        // abs($exception->getCode()) di system/Debug/Exceptions.php:363 — abs() dengan
        // teks dilempar TypeError, sehingga galat aslinya TIDAK PERNAH muncul di log
        // dan webhook membalas HTTP 500 "tanpa keterangan". Handler di bawah ini
        // menangkap galat apa pun yang lolos, menuliskan penyebab sebenarnya ke log,
        // lalu membalas HTTP 200 supaya pesan pelanggan tidak dibuang gateway.
        set_exception_handler(function ($e) {
            try {
                $raw = $GLOBALS['_bot_wa_raw_terakhir'] ?? '';
                logIt('[WEBHOOK TERTANGKAP] ' . get_class($e) . ': ' . $e->getMessage()
                    . ' di ' . basename((string) $e->getFile()) . ':' . (int) $e->getLine()
                    . ($raw !== '' ? ' | payload=' . substr((string) $raw, 0, 300) : ''));
            } catch (\Throwable $x) {
                // jangan sampai handler ini sendiri melempar
            }
            if (!headers_sent()) {
                http_response_code(200);
            }
            echo 'OK';
        });

        // ===== MAIN LOGIC =====
// ===== MAIN =====
// ── Penangkap error fatal ────────────────────────────────────────────────
// logIt() tidak sempat jalan kalau PHP mati di tengah alur (gejalanya: log
// berhenti mendadak dan webhook membalas HTTP 500 tanpa keterangan apa pun).
// Handler ini menulis error terakhir ke log yang sama dengan logIt(), sehingga
// penyebabnya bisa dibaca lewat ?log= — tanpa perlu membuka File Manager.
register_shutdown_function(function () {
    $err = error_get_last();
    if (!$err) {
        return;
    }
    if (!in_array($err['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true)) {
        return;
    }
    $pesan = sprintf('[FATAL] %s di %s:%d', $err['message'], basename((string) $err['file']), (int) $err['line']);
    @file_put_contents(FCPATH . '../../bot/wa_debug.log', date('Y-m-d H:i:s') . ' | ' . $pesan . PHP_EOL, FILE_APPEND);
});

$cfg = botLoadConfig();

if (isset($_GET['log']) && $_GET['log'] === WEBHOOK_SECRET) {
    header('Content-Type: text/plain; charset=utf-8');
    $lines = file_exists(LOG_FILE) ? file(LOG_FILE) : array();
    echo implode('', array_slice($lines, -500));
    exit;
}

if (($_GET['secret'] ?? '') !== WEBHOOK_SECRET) {
    http_response_code(403); exit('Forbidden');
}

try {
    ensureBotConversationStateTable($pdo);
} catch (\Throwable $e) {
    logIt("CONVERSATION STATE STORAGE ERROR: " . $e->getMessage());
    $this->response->setStatusCode(500);
    return $this->response->setJSON(['error' => 'Conversation state storage unavailable']);
}

// Catatan: cek bot_active dilakukan setelah parsing nomor pengirim,
// agar admin tetap bisa kirim perintah play/pause meski bot sedang off.

$raw  = file_get_contents('php://input');
$GLOBALS['_bot_wa_raw_terakhir'] = $raw;   // dipakai jaring pengaman agar payload tetap terekam
logIt("RAW: ".substr($raw, 0, 2000));
$data = json_decode($raw, true);
if (!$data) { http_response_code(200); exit('OK'); }

$phone    = normalizePhone($data['phone'] ?? '');
$type     = strtolower($data['messageType'] ?? '');

// Shortcut aktifkan-bot lewat tanda baca ditangani setelah parsing pesan (lihat $isFromMe).

// ── AUTO-RESUME (dipanggil cron VPS) ─────────────────────────────────────────
// Bukan pesan baru: cron mengirim ulang pesan pelanggan TERAKHIR yang tertinggal
// karena handoff pengantaran (bot dipause, admin tidak mengambil alih). Bot
// membukanya lalu menjawab memakai riwayat lengkap, jadi data yang sudah
// diberikan pelanggan tidak ditanyakan ulang.
if (($_GET['resume'] ?? '') === '1') {
    // Jalur ini hanya dipicu cron/admin (dijaga secret): izinkan balasan walau nomor
    // tercatat di CRM/broadcast, karena manusia sudah memerintahkan jawaban.
    $GLOBALS['_bot_wa_izinkan_crm'] = true;
    // Saat menjawab pesan tertinggal, gerbang handoff/pengantaran TIDAK boleh menelan
    // pesan lagi — tujuan resume justru memberi jawaban, bukan menunda ke admin.
    $GLOBALS['_bot_wa_paksa_jawab'] = true;
    // Pilih pertanyaan NYATA terakhir (lewati "min", "halo", tanda baca) dan minta
    // AI menjawab langsung — bukan menyambungkan ke admin lagi.
    try {
        $qRiwayat = $pdo->prepare("SELECT content FROM bot_wa_history WHERE phone = ? AND role = 'user' ORDER BY id DESC LIMIT 12");
        $qRiwayat->execute([$phone]);
        $pertanyaan = '';
        $kumpulan = array();
        foreach ($qRiwayat->fetchAll(\PDO::FETCH_COLUMN) as $isiLama) {
            $bersih = trim((string) $isiLama);
            $kecil = strtolower(preg_replace('/[^a-z ]/i', '', $bersih));
            if ($bersih === '' || mb_strlen($bersih) < 8) { continue; }
            if (preg_match('/^(min+|admin|mimin|halo|hallo|pagi|siang|malam|sore|tes|ok|oke|siap)$/', trim($kecil))) { continue; }
            if (stripos($bersih, '[Lokasi:') !== false) { continue; }
            $kumpulan[] = $bersih;
            if (count($kumpulan) >= 3) { break; }
        }
        if ($kumpulan) {
            $pertanyaan = implode(' || ', array_reverse($kumpulan));
        }
        if ($pertanyaan !== '') {
            $data['message'] = "[PERMINTAAN ADMIN: jawab langsung pertanyaan pelanggan ini tanpa menyambungkan ke admin lagi] " . $pertanyaan;
        }
    } catch (\Throwable $e) {
        logIt("AUTO-RESUME: gagal memilih pertanyaan terakhir: " . $e->getMessage());
    }
    try {
        $pdo->prepare("UPDATE bot_paused_phones SET status='play', updated_at=? WHERE phone=?")
            ->execute([date('Y-m-d H:i:s'), $phone]);
    } catch (\Throwable $e) {
        logIt("AUTO-RESUME: gagal membuka pause $phone: " . $e->getMessage());
    }
    // id unik supaya penjaga duplikat tidak menolak pesan yang diputar ulang
    $data['id'] = 'resume-' . $phone . '-' . time() . '-' . rand(100, 999);
    logIt("AUTO-RESUME: pesan tertinggal dari $phone diproses ulang (pause handoff dibuka)");
}

// Nomor yang tidak menyisakan satu digit pun tidak mungkin dibalas. Ini terjadi
// pada kiriman yang diteruskan gateway dengan pengirim bukan nomor telepon
// (mis. "status@broadcast" / "status"), sehingga normalizePhone() menghasilkan
// string kosong: bot tetap memanggil AI dan mengirim balasan ke tujuan kosong,
// gagal 3x (HTTP 500) dan menyisakan riwayat dengan phone='' yang mengacaukan
// percakapan pelanggan lain pada pemeriksaan. Jangan proses sama sekali.
if ($phone === '') {
    logIt("SKIP: nomor kosong setelah normalisasi (pengirim asli=" . substr((string) ($data['phone'] ?? ''), 0, 40) . ") — pesan tidak diproses");
    http_response_code(200); exit('OK');
}

// Nomor pribadi Owner (Pak Ridwan) DILAYANI seperti pelanggan biasa.
// Dulu blok ini membuat pesan Owner tidak pernah dibalas (Owner, 5 Nov 2026:
// "saya chat ke 08121084 knp ngga di bls"). Chat pribadi Owner dengan orang lain
// sudah dicegah di jembatan WA (sesi p_1_wa_1 diabaikan).
if (strpos($phone, '895384314416') !== false) {
    logIt("PESAN OWNER: $phone diproses seperti pelanggan biasa (penjaga lama dimatikan 5 Nov 2026).");
}

// Ambil teks dari berbagai kemungkinan field JSON
$text = '';
if (isset($data['message']) && is_string($data['message'])) {
    $text = $data['message'];
} elseif (isset($data['caption']) && is_string($data['caption'])) {
    $text = $data['caption'];
} elseif (isset($data['interactive']['button_reply']['title'])) {
    $text = $data['interactive']['button_reply']['title'];
} elseif (isset($data['interactive']['list_reply']['title'])) {
    $text = $data['interactive']['list_reply']['title'];
}

// Deteksi gambar yang dikirim Wablas sebagai messageType=text tapi ada field file/url
$hasFile = !empty($data['file']) || !empty($data['url']);
if ($hasFile && empty($text)) {
    $type = 'image'; // paksa jadi image agar masuk handler foto
    logIt("WABLAS IMAGE DETECTED: type dipaksa jadi image (file/url ada, message kosong)");
}

// KHUSUS KATALOG & CRM: Jika teks kosong tapi ada data produk atau TicketID, anggap sebagai sapaan katalog
// Khusus: jika ada file/url (gambar), JANGAN masuk sini
if (empty($text) && !$hasFile && (isset($data['product_id']) || isset($data['product']) || isset($data['ticketId']) || $type === 'order' || $type === 'product')) {
    $text = 'Pesan via katalog';
    logIt("CATALOG/CRM BYPASS (Empty message but TicketID/Product info found)");
}

$text = trim($text);
$isGroup  = !empty($data['isGroup']);
$isFromMe = !empty($data['isFromMe']);
// Tanda baca tunggal '*' / '.' = perintah admin mengaktifkan bot di chat ini.
// Jembatan kadang tidak menandainya sebagai pesan operator, sehingga dulu masuk
// ke AI dan bot balas "maksudnya tanya apa ya" (Owner, 6 Nov 2026).
if (in_array($text, array('*', '.'), true)) {
    $isFromMe = true;
}
$GLOBALS['_bot_wa_customer_phone'] = (!$isGroup && !$isFromMe) ? $phone : '';
// Teks masuk disimpan di GLOBAL supaya penjaga link form di sendWA() bisa membaca
// apakah pelanggan baru menyebut lokasi/alamat (Owner 11 Des 2026).
$GLOBALS['_bot_wa_text_masuk'] = (string) $text;
// Balasan untuk pesan MASUK dari pelanggan selalu boleh, termasuk nomor yang
// pernah masuk daftar broadcast/CRM — mereka yang memulai chat, bukan bot.
if (!$isGroup && !$isFromMe) {
    $GLOBALS['_bot_wa_izinkan_crm'] = true;
}

logIt("phone=$phone type=$type isGroup=".($isGroup?'true':'false')." msg=".substr($text, 0, 80));

$isLocation = ($type === 'location') || 
                   (stripos($text, 'maps.google.com') !== false || 
                    stripos($text, 'google.com/maps') !== false || 
                    stripos($text, 'maps.app.goo.gl') !== false || 
                    stripos($text, 'goo.gl/maps') !== false);
// Penanda dipakai jalur bawah (balasan lokasi & lampiran alamat) — TIDAK boleh
// menyentuh isi teks pelanggan sendiri (lihat catatan di dalam blok).
$GLOBALS['_bot_wa_lokasi_aktif'] = false;
$GLOBALS['_lokasi_gagal_baca']   = false;
if ($isLocation) {
    $GLOBALS['_bot_wa_lokasi_aktif'] = true;
    // Simpan teks ASLI dari pelanggan: teks hasil locationToText() adalah kalimat
    // buatan bot sendiri ("...sambungkan ke admin...") dan TIDAK boleh dipakai
    // sebagai masukan detektor emosi — dulu itu memicu HUMAN_HANDOFF palsu,
    // setelah itu bot diam selamanya untuk nomor tersebut.
    $teksAsli = (string) $text;
    $locData = parseLocation($data);

    // Tautan peta yang dikirim sebagai TEKS (maps.app.goo.gl / goo.gl/maps /
    // google.com/maps) tidak membawa lat/lng di payload. Perbaikan 15 Okt 2026:
    // dulu teksnya langsung diganti penanda [LOKASI_TIDAK_TERBACA] sehingga
    // tautannya HILANG sebelum dibaca AI dan handler lokasi memakai jarak 0 km
    // (bukti log 15 Okt 12:13:57: pelanggan 628136548995 mengirim
    // https://maps.app.goo.gl/21Jmt2EGbMG5N3DJ9?g_st=aw lalu dibalas 0 km).
    // Sekarang tautannya diikuti (redirect) untuk mengambil koordinat/nama tempat.
    if (!$locData && trim($teksAsli) !== '') {
        $locData = koordinatDariTautanPeta($teksAsli);
    }

    if ($locData) {
        $text = locationToText($locData);
        $GLOBALS['_bot_wa_text_masuk'] = (string) $text;   // penjaga link form membaca teks final
        logIt("LOCATION parsed: lat={$locData['lat']} lng={$locData['lng']} sumber=" . ($locData['sumber'] ?? 'tidak diketahui'));
        // Simpan data koordinat mentah ke pending agar bisa dipakai di handler lokasi
        $GLOBALS['_locRaw'] = $locData;
    } else {
        // JANGAN keluar diam-diam. Dulu di sini bot langsung exit tanpa balasan,
        // jadi pelanggan yang share lokasi tidak dapat jawaban apa pun kalau
        // bentuk payload-nya tidak terbaca.
        $keys = implode(', ', array_keys($data));
        logIt("LOCATION: gagal parse koordinat. Keys tersedia: [$keys]");
        logIt("LOCATION: isi payload = " . substr(json_encode($data), 0, 500));
        // Teks asli pelanggan DIPERTAHANKAN apa adanya (tautan peta/alamat yang ia
        // tulis tetap ikut ke AI dan ke penanganan di bawah). Penanda hanya di
        // $GLOBALS supaya tidak mengganti isi pesan pelanggan.
        $GLOBALS['_lokasi_gagal_baca'] = true;
        $text = trim($teksAsli);
    }
}

// -- Deteksi alamat TEKS (bukan share-location) -- akan di-geocode di bawah --
// Badan pesan dibersihkan DULU: emoji, garis kotak, dan baris template pesanan
// (No. Pesanan/INV, Laptop, Durasi, Ongkir, Rp …) tidak pernah memuat alamat.
// Bukti 15 Okt 2026 13:44:47 nomor 628136548995: seluruh teks konfirmasi pesanan
// dianggap "alamat" -> geocoding jalan 5 detik lalu gagal ("tidak ditemukan
// setelah 1 kandidat"), padahal alamat kirimnya ADA di data pesanan ci_rentals.
$teksAlamatBersih    = bersihkanTeksAlamat($text);
$isKonfirmasiPesanan = (!$isLocation) && pesanKonfirmasiPesanan($text);
$GLOBALS['_teks_alamat_bersih'] = $teksAlamatBersih;
$GLOBALS['_konfirmasi_pesanan'] = $isKonfirmasiPesanan;
$isAddressText = (!$isLocation) && $teksAlamatBersih !== '' && looksLikeFullAddress($teksAlamatBersih);
if ($isKonfirmasiPesanan) {
    logIt("PESANAN/KONFIRMASI terdeteksi (bukan alamat): alamat akan diambil dari data pesanan, bukan dari badan pesan");
}

// Perluas tipe yang diterima: text, image, document, audio, voice, ptt, product, order, interactive
$allowedTypes = ['text', 'image', 'document', 'audio', 'voice', 'ptt', 'product', 'order', 'interactive'];

// ── Deteksi gambar tanpa caption = kemungkinan bukti transfer ──────────────
$isImageNoCaption = ($type === 'image' && empty($text));
if ($isImageNoCaption) {
    $text = '[GAMBAR_DIKIRIM]';
    logIt("IMAGE without caption detected — treating as possible bukti transfer");
}

// ── Tulisan MANUSIA (admin) yang dikirim dari HP ─────────────────────────
// Owner 13 Okt 2026: "bot harus baca chat yng di balas admin ... masa bot balas ngga bs,
// bot harus baca chat terakhir dr sisi manusia istana komputer".
// Sebab nyata: admin menjawab "boleh kirim ktp kak, saya bantu input manual" (17:58),
// tetapi bot membalas "untuk input data tetap harus lewat form" (19:36) — bot menyangkal
// rekan sendiri karena tulisan admin tidak pernah masuk riwayat.
// Jembatan menandai pesan keluar yang BUKAN kiriman bot dengan `dariOperator`.
// Disimpan sebagai peran 'admin' supaya AI tahu apa yang sudah dijanjikan manusia,
// dan bot TIDAK membalas pesan kita sendiri (kalau dibalas, bot berbalas-balasan sendiri).
if (!empty($data['dariOperator'])) {
    try {
        $pdoOp = connectDB();
        $isiOp = trim((string) $text);
        if ($isiOp === '') {
            $isiOp = ($type === 'image') ? '[Admin mengirim gambar]' : '[Admin mengirim lampiran]';
        }
        if (!$isGroup) {
            saveHistory($pdoOp, $phone, 'admin', $isiOp);
            logIt("OPERATOR: tulisan admin disimpan ke riwayat ($phone): " . mb_substr($isiOp, 0, 80));

            $cmdLower = strtolower($isiOp);
            $nowStr = date('Y-m-d H:i:s');
            // Shortcut admin: # atau 'pause' / 'pause bot' untuk pause bot nomor ini
            if ($cmdLower === '#' || $cmdLower === '#stop' || $cmdLower === 'pause' || $cmdLower === 'pause bot') {
                $pdoOp->prepare("INSERT INTO bot_paused_phones (phone, paused_by, status, created_at, updated_at) VALUES (?, 'admin', 'paused', ?, ?) ON DUPLICATE KEY UPDATE paused_by='admin', status='paused', created_at=VALUES(created_at), updated_at=VALUES(updated_at)")
                    ->execute([$phone, $nowStr, $nowStr]);
                transitionBotConversation($pdoOp, $phone, 'HUMAN_HANDOFF', 'MEMINTA MANUSIA', 1.0, 'Diambil alih secara manual oleh admin via HP', null, false, true);
                logIt("OPERATOR SHORTCUT #: bot di-pause 1 jam untuk nomor $phone");
            }
            // Shortcut admin: * atau 'play' / 'play bot' untuk unpause bot nomor ini
            else if (in_array($cmdLower, array('*', '.', 'play', 'play bot'), true)) {
                $pdoOp->prepare("INSERT INTO bot_paused_phones (phone, paused_by, status, created_at, updated_at) VALUES (?, 'admin', 'play', ?, ?) ON DUPLICATE KEY UPDATE status='play', updated_at=VALUES(updated_at)")
                    ->execute([$phone, $nowStr, $nowStr]);
                transitionBotConversation($pdoOp, $phone, 'ACTIVE', 'NORMAL', 1.0, 'Diaktifkan kembali oleh admin via HP', null, false, true);
                logIt("OPERATOR SHORTCUT *: bot diaktifkan kembali untuk nomor $phone");

                // Perintah Owner 6 Nov 2026: '*' harus LANGSUNG dijawab bot, bukan cuma
                // membuka pause. Bot memutar pesan terakhir pelanggan lewat jalur resume
                // (?resume=1) sehingga jawabannya mempertimbangkan seluruh riwayat chat.
                try {
                    $qLastOp = $pdoOp->prepare("SELECT content FROM bot_wa_history WHERE phone = ? AND role = 'user' ORDER BY id DESC LIMIT 1");
                    $qLastOp->execute([$phone]);
                    $pesanOp = trim((string) $qLastOp->fetchColumn());
                    if ($pesanOp !== '') {
                        $selfUrlOp = 'https://istanakomputer.com/HRIS/webhook-wa?secret=' . urlencode(WEBHOOK_SECRET) . '&resume=1';
                        $payloadOp = json_encode(array(
                            'id'          => 'op-play-' . $phone . '-' . time(),
                            'phone'       => $phone,
                            'messageType' => 'text',
                            'message'     => $pesanOp,
                            'pushName'    => 'Pelanggan',
                            'isGroup'     => false,
                        ));
                        $chOp = curl_init($selfUrlOp);
                        curl_setopt_array($chOp, array(
                            CURLOPT_POST           => true,
                            CURLOPT_POSTFIELDS     => $payloadOp,
                            CURLOPT_RETURNTRANSFER => true,
                            CURLOPT_TIMEOUT        => 120,
                            CURLOPT_CONNECTTIMEOUT => 10,
                            CURLOPT_HTTPHEADER     => array('Content-Type: application/json'),
                        ));
                        curl_exec($chOp);
                        $kodeOp = curl_getinfo($chOp, CURLINFO_HTTP_CODE);
                        curl_close($chOp);
                        logIt("OPERATOR SHORTCUT *: jawab-otomatis dipicu (HTTP $kodeOp) untuk pesan terakhir: " . mb_substr($pesanOp, 0, 80));
                    } else {
                        logIt("OPERATOR SHORTCUT *: tidak ada pesan pelanggan untuk dijawab");
                    }
                } catch (\Throwable $e) {
                    logIt("OPERATOR SHORTCUT * auto-reply gagal: " . $e->getMessage());
                }
            }
        } else {
            logIt("OPERATOR: tulisan admin di grup tidak dimasukkan ke riwayat pribadi ($phone)");
        }
    } catch (\Throwable $e) {
        logIt("OPERATOR: gagal menyimpan tulisan admin: " . $e->getMessage());
    }
    http_response_code(200); exit('OK');
}

// ── Handle jika ada telpon / missed call ─────────────────────────────────────
$isCall = ($type === 'call' || $type === 'missed_call' || $type === 'voice_call' || strpos($type, 'call') !== false);
if ($isCall && !$isGroup) {
    logIt("CALL DETECTED: from $phone (type=$type)");
    try {
        $pdo = connectDB();
    } catch (Exception $e) {
        logIt("CALL DB CONNECT ERROR: ".$e->getMessage());
        $pdo = null;
    }
    $token = $cfg['wablas_token'] ?? '';
    $url   = rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/');
    $replyMsg = "Maaf kak, nomor ini buat chat aja ya 🙏";
    
    sendWA($phone, $replyMsg, $token, $url);
    if ($pdo) {
        saveHistory($pdo, $phone, 'user', '[Mencoba menelpon]');
        saveHistory($pdo, $phone, 'assistant', $replyMsg);
    }
    http_response_code(200); exit('OK');
}

// Dokumen (PDF/gambar terkirim sebagai dokumen) tanpa caption sebelumnya keluar
// diam-diam di gerbang berikut, sehingga pelanggan tidak dibalas sama sekali.
// Bila ada file/url, perlakukan seperti gambar supaya ikut dibaca.
if ($type === 'document' && (!empty($data['file']) || !empty($data['url']))) {
    logIt("DOCUMENT diteruskan sebagai gambar (file/url ada) — sebelumnya keluar diam-diam");
    $type = 'image';
    $isImageNoCaption = empty(trim($text));
}

// ── Agen AI di grup WhatsApp ────────────────────────────────────────────
// Owner memasukkan agen (mis. "Bagas") ke sebuah grup WA. Pesan di grup itu
// dilayani agen tersebut, dan balasannya dikirim KE GRUP — bukan ke chat
// pribadi. Grup yang tidak terdaftar di sini tetap diabaikan seperti dulu,
// supaya grup lain (keluarga, vendor) tidak ikut dibalas bot.
function agenGrupWa(string $chatId): array
{
    $peta = [
        // id grup tanpa akhiran @g.us => identitas agen yang melayani grup itu.
        // 120363416419584492 = "ISTANA KOMPUTER" (11 anggota) — grup yang dipilih
        // Owner untuk dilayani agen (tempat pelanggan/tim bertanya).
        // Hanya grup yang terdaftar di sini yang dilayani; bot ini juga menjadi
        // anggota 11 grup lain (termasuk grup publik ribuan orang: Seller Growth
        // Community 1.809 anggota, BigSeller Expo 1.021 anggota) — semuanya tetap
        // diabaikan, tidak akan pernah dibalas bot.
        '120363416419584492' => [
            'nama'  => 'Bagas',
            'peran' => 'Asisten CS di grup ISTANA KOMPUTER',
            'gaya'  => 'Perkenalkan diri sebagai Bagas, anggota tim yang membantu di grup ini.',
        ],
    ];
    $bersih = preg_replace('/@.*$/', '', $chatId);
    return $peta[$bersih] ?? [];
}

// Untuk pesan grup, jembatan mengisi `phone` dengan NOMOR PENGIRIM; id grup ada
// di group.group_id. Memakai $phone apa adanya membuat pencarian agen selalu
// gagal (log: "phone=62895... isGroup=true" padahal pengirim bukan grup).
$grupIdAsli = $isGroup ? trim((string) ($data['group']['group_id'] ?? '')) : '';
$grupIdBersih = $grupIdAsli !== '' ? (string) preg_replace('/@.*$/', '', $grupIdAsli) : '';
$agenGrup = ($isGroup && $grupIdBersih !== '') ? agenGrupWaDaftar($grupIdBersih) : [];
$isGroupDilayani = false;
// sendWA() adalah fungsi tingkat atas: di dalamnya variabel method ini TIDAK
// terlihat. Kalau fungsi itu menyebut $isGroupDilayani langsung, PHP melempar
// "Undefined variable" -> CodeIgniter mengubahnya jadi ErrorException dan
// webhook membalas HTTP 500 untuk SETIAP balasan (bot diam total). Karena itu
// nilainya dicerminkan ke $GLOBALS dan dibaca dari sana.
$GLOBALS['_bot_wa_is_group'] = false;

if ((!$isLocation && !in_array($type, $allowedTypes)) || (empty($text) && !$isImageNoCaption) || ($isGroup && !$agenGrup)) {
    if ($isGroup) {
        logIt("SKIP: Pesan grup " . ($grupIdBersih !== '' ? $grupIdBersih : $phone) . " diabaikan (tidak ada agen yang ditugaskan di grup ini)");
    } else {
        $keys = implode(', ', array_keys($data));
        logIt("SKIP: Tipe '$type' tidak didukung atau teks kosong. Keys tersedia: [$keys]. Text: " . substr($text, 0, 50));
        // Pesan TANPA isi dari pelanggan dulu diabaikan tanpa balasan sama sekali.
        // Bentuk inilah yang muncul saat share-location tidak terpetakan sempurna
        // (bukti 15 Okt 13:31:12 & 13:31:36 nomor 628136548995: isi kosong,
        // messageType text) — pelanggan lalu menulis "Ini kak sudah di share lok tadi".
        // Sekarang pelanggan dibalas sekali (maks 1x / 10 menit, lihat fungsinya).
        if (!$isFromMe && $type === 'text' && trim((string) $text) === '') {
            kirimPermintaanLokasiKosong($pdo, $phone);
        }
    }
    http_response_code(200); exit('OK');
}

if ($isGroup && $agenGrup) {
    // Hanya menjawab bila agennya benar-benar dipanggil. Tiga bentuk yang harus
    // diterima, karena WhatsApp menuliskan mention sebagai @<nomor>, bukan nama:
    //   1. nama agen sebagai kata utuh   -> "bagas", "@bagas", "bagas, cek dong"
    //   2. mention nomor bot             -> "@6281210846420" (yang muncul saat tap-@)
    //   3. nomor bot gaya lokal/LID      -> "081210846420", "152252379594937"
    $teksKecil = mb_strtolower((string) $text);
    $dipanggil = false;
    foreach (['bagas'] as $namaAgen) {
        if (preg_match('/\b' . preg_quote($namaAgen, '/') . '\b/u', $teksKecil)) {
            $dipanggil = true;
            break;
        }
    }
    if (!$dipanggil) {
        foreach (['6281210846420', '081210846420', '152252379594937'] as $nomorBot) {
            if (strpos($teksKecil, $nomorBot) !== false) {
                $dipanggil = true;
                break;
            }
        }
    }
    // Pemicu kedua: mention NOMOR BOT (atau nama "hendry") = memanggil TIM IT, bukan
    // agen CS. Pesannya hanya DISIMPAN supaya bisa dibaca & dikerjakan lewat proses
    // kerja (pengawas grup di VPS), TIDAK dibalas agen CS di sini — kalau dibalas dua
    // kali (CS + IT) percakapan di grup jadi kacau.
    $dipanggilIt = false;
    foreach (['6281210846420', '081210846420', '152252379594937', 'hendry'] as $penandaIt) {
        if (strpos($teksKecil, $penandaIt) !== false) {
            $dipanggilIt = true;
            break;
        }
    }

    // Ambil pengirim lebih dulu (dipakai untuk menyimpan jejak diskusi di bawah).
    $pengirimGrupCatat = trim((string) ($data['group']['sender'] ?? ''));
    if ($pengirimGrupCatat === '') {
        $pengirimGrupCatat = trim((string) $phone);
    }

    // ── GERBANG GRUP (arahan Owner 15 Okt 2026) ─────────────────────────────
    // Kejadian pemicunya: 15 Okt 2026 ~14:51-14:52 WIB, permintaan staf di grup
    // "ISTANA KOMPUTER" (120363416419584492) dijawab SENDIRI oleh agen: satu agen
    // menyusun "rencana pengiriman", satu lagi MENGARANG surat penawaran berisi
    // harga ("QUOTATION_ISSUED"). Owner: "ini kok di grup balas gini? benerin
    // sekarang" + aturan baru: bila orang mengajukan permintaan di GRUP, bot
    // TIDAK boleh menjawab/mengerjakan sendiri.
    //
    // Karena itu pesan grup HANYA DICATAT di sini (jejak diskusi tetap ada) dan
    // bot HRIS TIDAK pernah membalas permintaan grup — termasuk saat namanya
    // dipanggil. Balasan grup dipegang jembatan WA (wa-gateway/bridge.py):
    //   * SATU baris tetap saat permintaan masuk  -> "Baik Pak, segera saya instruksikan ke tim terkait untuk perbaikan."
    //   * SATU baris tetap setelah selesai        -> "Silahkan di cek kembali pak, sudah di betulkan tim."
    //   * lalu lapor ke Owner (Telegram DM) + tiket antrean ACC yang sudah ada.
    // Bot tidak pernah memuat harga, penawaran/dokumen QUO/…, stok, atau rencana.
    // Ubah ke false HANYA bila Owner meminta agen CS di grup aktif lagi.
    $gerbangGrup = true;
    if (!empty($data['gerbangGrup'])) {
        $gerbangGrup = true;   // penanda dari jembatan WA (bridge.py)
    }

    if ($gerbangGrup || !$dipanggil || $dipanggilIt) {
        // Semua pesan grup TERDAFTAR disimpan ke riwayat, termasuk yang tidak memanggil
        // siapa pun. Dulu pesan semacam itu langsung dibuang (exit) sehingga tidak ada
        // jejak diskusi grup yang bisa dibaca tim/agen. Diperlukan sejak Owner meminta
        // agar agen membaca diskusi grup dan mengerjakan instruksi yang menyebut bot.
        try {
            $pdoCatat = connectDB();
            $teksCatat = (string) $text;
            if ($pengirimGrupCatat !== '' && strpos($teksCatat, '[dari ') !== 0) {
                $teksCatat = "[dari {$pengirimGrupCatat}] " . $teksCatat;
            }
            saveHistory($pdoCatat, $grupIdBersih, 'user', $teksCatat);
            if ($gerbangGrup) {
                logIt("GERBANG GRUP: pesan grup $grupIdBersih disimpan (pengirim "
                    . ($pengirimGrupCatat ?: '?') . ") — bot TIDAK membalas; "
                    . "balasan/ACC lewat jembatan WA + Owner");
            } else {
                logIt(($dipanggilIt ? 'GRUP IT: ' : 'GRUP catat: ')
                    . "pesan grup $grupIdBersih disimpan (pengirim " . ($pengirimGrupCatat ?: '?') . ")"
                    . ($dipanggilIt ? ' — menunggu dikerjakan tim IT, tidak dibalas agen CS' : ''));
            }
        } catch (\Throwable $e) {
            logIt('GRUP catat: gagal menyimpan pesan grup: ' . $e->getMessage());
        }
        if ($gerbangGrup) {
            http_response_code(200);
            exit('OK');   // bot berhenti di sini: TIDAK ada balasan ke grup
        }
        if ($dipanggilIt) {
            http_response_code(200);
            exit('OK');
        }
        logIt("GRUP AGEN: pesan grup $phone diabaikan (agen {$agenGrup['nama']} tidak dipanggil)");
        http_response_code(200);
        exit('OK');
    }

    // (Jalur lama) Grup ini punya agen dan agennya dipanggil: teruskan ke alur normal,
    // tetapi tandai supaya prompt memakai gaya "anggota tim di grup" dan balasan tetap
    // dikirim ke grup. Nomor grup dipakai apa adanya ($phone), jadi riwayat &
    // jeda disimpan per-grup — jembatan gateway yang tahu ini JID grup.
    // TIDAK DILEWATI selama $gerbangGrup = true (aturan Owner 15 Okt 2026).
    $isGroupDilayani = true;
    $GLOBALS['_bot_wa_is_group'] = true;
    $isGroup = false;
    // Pengirim diambil DULU (payload grup: nomor pengirim ada di group.sender
    // atau di field phone), baru identitas percakapan diganti ke id grup.
    $pengirimGrup = trim((string) ($data['group']['sender'] ?? ''));
    if ($pengirimGrup === '') {
        $pengirimGrup = trim((string) $phone);
    }
    // Identitas percakapan = GRUP, bukan pengirim: kalau tertukar, riwayat
    // tercampur dengan chat pribadi pengirim dan balasan dikirim ke pribadinya.
    $phone = $grupIdBersih;
    if ($pengirimGrup !== '' && strpos((string) $text, '[dari ') !== 0) {
        $text = "[dari {$pengirimGrup}] " . (string) $text;
    }
    logIt("GRUP AGEN: grup $phone dipanggil untuk agen {$agenGrup['nama']} (pengirim: " . ($pengirimGrup ?: 'tidak diketahui') . ")");
}

// DB
try {
    $pdo = connectDB();
    // Buat tabel pause per nomor jika belum ada
    $pdo->exec("CREATE TABLE IF NOT EXISTS bot_paused_phones (
        id INT AUTO_INCREMENT PRIMARY KEY,
        phone VARCHAR(30) NOT NULL UNIQUE,
        paused_by VARCHAR(30) DEFAULT NULL,
        status VARCHAR(50) DEFAULT 'play',
        updated_at DATETIME DEFAULT NULL,
        created_at DATETIME DEFAULT NOW()
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->exec("
        INSERT INTO bot_conversation_state (phone, state, emotion, confidence, reason, updated_at)
        SELECT phone, 'PAUSED_EMOTION', 'MARAH', 0.950, 'Status marah lama dimigrasikan', NOW()
        FROM bot_paused_phones
        WHERE paused_by = 'angry' AND status = 'paused'
        ON DUPLICATE KEY UPDATE
            state = IF(state IN ('STOP_REQUESTED', 'HUMAN_HANDOFF'), state, 'PAUSED_EMOTION')
    ");

    // --- DEDUPLICATION OF WEBHOOK RETRIES ---
    $msgId = $data['id'] ?? $data['message_id'] ?? $data['msg_id'] ?? null;
    if ($msgId) {
        $pdo->exec("CREATE TABLE IF NOT EXISTS bot_processed_messages (
            id VARCHAR(100) PRIMARY KEY,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        $stmtCek = $pdo->prepare("SELECT 1 FROM bot_processed_messages WHERE id = ?");
        $stmtCek->execute([$msgId]);
        if ($stmtCek->fetchColumn()) {
            logIt("DUPLICATE WEBHOOK: Message ID $msgId already processed. Exiting.");
            http_response_code(200); exit('OK');
        }

        $pdo->prepare("INSERT INTO bot_processed_messages (id) VALUES (?)")->execute([$msgId]);

        // 1% chance clean up old processed messages (older than 2 days)
        if (rand(1, 100) === 1) {
            $pdo->exec("DELETE FROM bot_processed_messages WHERE created_at < DATE_SUB(NOW(), INTERVAL 2 DAY)");
        }
    }

    // --- PENJAGA KIRIMAN GANDA SAAT ID PESAN BERBEDA ---
    // WAHA bisa mengirim pesan yang sama dua kali dengan id berbeda (satu versi
    // beralamat LID, satu versi nomor telepon). Penjaga berbasis id di atas tidak
    // menangkapnya, sehingga bot menjawab dua kali dan pelanggan bertanya
    // "kenapa duplicate" (bukti 2 Nov 2026 12:36-12:37 WIB, 6285155414840).
    // Di sini pesan teks yang persis sama dari nomor sama dalam 120 detik diabaikan.
    $trimmedText = trim((string) $text);
    if (!$isGroup && $type === 'text' && mb_strlen($trimmedText) >= 2) {
        $dupWindow = mb_strlen($trimmedText) >= 12 ? 120 : 30;
        try {
            $stmtDup = $pdo->prepare("SELECT COUNT(*) FROM bot_wa_history
                WHERE phone = ? AND role = 'user' AND content = ?
                  AND created_at >= NOW() - INTERVAL {$dupWindow} SECOND");
            $stmtDup->execute([$phone, $trimmedText]);
            if ((int) $stmtDup->fetchColumn() >= 1) {
                logIt("DUPLIKAT MASUK (id berbeda): pesan sama dari $phone dalam {$dupWindow} detik — diabaikan");
                http_response_code(200); exit('OK');
            }
        } catch (\Throwable $e) {
            logIt("PENJAGA DUPLIKAT gagal dicek: " . $e->getMessage());
        }
    }

    // Jalankan migrasi kolom jika tabel lama (dengan reason) masih ada
    try {
        $stmtMigrate = $pdo->query("SHOW COLUMNS FROM bot_paused_phones LIKE 'reason'");
        if ($stmtMigrate->fetch()) {
            $pdo->exec("ALTER TABLE bot_paused_phones CHANGE COLUMN reason status VARCHAR(50) DEFAULT 'play'");
        }
        
        $stmtUpdateAt = $pdo->query("SHOW COLUMNS FROM bot_paused_phones LIKE 'updated_at'");
        if (!$stmtUpdateAt->fetch()) {
            $pdo->exec("ALTER TABLE bot_paused_phones ADD COLUMN updated_at DATETIME DEFAULT NULL AFTER status");
        }
    } catch (\Throwable $e) {}

    logIt("DB OK v4 crm-play-gate");

    // ── LARANGAN KERAS: Nomor CRM Leads / Broadcast tidak boleh dibalas bot rental ──
    // Pengecualian: admin sengaja mengaktifkan bot untuk nomor ini ('*' / 'play bot')
    // dan pemutaran ulang pesan lewat jalur resume (?resume=1, dijaga secret).
    $adminAktifkan = ($isFromMe && in_array(strtolower(trim((string) $text)), array('*', 'play bot'), true));
    $jalurResume   = (($_GET['resume'] ?? '') === '1');
    // Default AKTIF (arahan Owner 7 Nov 2026): nomor yang terdaftar di CRM Leads /
    // Broadcast tidak boleh dibalas bot rental. Dulu kuncinya kosong di bot_config.json
    // sehingga `!empty()` selalu false dan lead outreach ikut dibalas skrip sewa
    // (kasus PT Upaya Riksa Patra). Matikan hanya dengan blokir_crm_lead=false eksplisit.
    $blokirCrm = array_key_exists('blokir_crm_lead', (array) $cfg) ? !empty($cfg['blokir_crm_lead']) : true;
    // Pengecualian TETAP: bila admin sudah pernah menekan '*' / 'play bot' untuk nomor
    // ini, bot_paused_phones berstatus 'play' (paused_by='admin'). Dulu pengecualian
    // hanya berlaku pada pesan admin itu sendiri, sehingga pesan pelanggan berikutnya
    // tetap diblokir dan admin harus menekan '.'/'*' berulang kali (kasus 6285974627101,
    // 12 Nov 2026). Sekarang status 'play' milik admin = nomor dibebaskan dari gerbang CRM.
    $adminBebaskanCrm = false;
    try {
        $stmtBebas = $pdo->prepare("SELECT status, paused_by FROM bot_paused_phones WHERE phone = ? LIMIT 1");
        $stmtBebas->execute([$phone]);
        $rowBebas = $stmtBebas->fetch(PDO::FETCH_ASSOC);
        if ($rowBebas
            && strtolower((string) $rowBebas['status']) === 'play'
            && (string) ($rowBebas['paused_by'] ?? '') === 'admin') {
            $adminBebaskanCrm = true;
        }
    } catch (\Throwable $e) {}
    if ($blokirCrm && !$adminBebaskanCrm && isCrmOrBroadcastRecipient($pdo, $phone) && !$adminAktifkan && !$jalurResume) {
        saveHistory($pdo, $phone, 'user', !empty($text) ? $text : ($type === 'image' ? '[Mengirim foto]' : '[Pesan masuk]'));
        $nowStr = date('Y-m-d H:i:s');
        $pdo->prepare("INSERT INTO bot_paused_phones (phone, paused_by, status, created_at, updated_at) VALUES (?, 'crm_lead', 'paused', ?, ?) ON DUPLICATE KEY UPDATE paused_by='crm_lead', status='paused', updated_at=VALUES(updated_at)")
            ->execute([$phone, $nowStr, $nowStr]);
        logIt("BLOKIR/SKIP: nomor $phone terdaftar di CRM Leads / Broadcast. Dilarang keras dibalas oleh bot rental!");
        http_response_code(200); exit('OK');
    }

    // ── ABAIKAN PESAN OTOMATIS (autoresponder / jam kerja kantor) ─────────────
    // Nomor kantor sering menjawab otomatis ("Terima kasih telah menghubungi …",
    // "Kami sedang tidak ada saat ini …", "Kantor kami buka pukul …"). Dulu bot
    // membalas balasan otomatis itu dengan skrip sewa (kasus PT Upaya Riksa Patra,
    // 7 Nov 2026). Pesan seperti ini bukan manusia, jadi cukup dicatat lalu berhenti.
    if (!$isFromMe && !$isGroup && !empty($text)) {
        $teksCek = strtolower(preg_replace('/\s+/', ' ', (string) $text));
        $polaAuto = array(
            'terima kasih telah menghubungi',
            'terima kasih atas pesan anda',
            'kami sedang tidak ada saat ini',
            'akan merespons secepat mungkin',
            'kantor kami buka pukul',
            'pesan anda telah kami terima',
            'balasan otomatis',
            'auto-reply', 'auto reply', 'autoreply',
            'this is an automated',
            'we will get back to you',
            'out of office',
        );
        foreach ($polaAuto as $pola) {
            if (strpos($teksCek, $pola) !== false) {
                saveHistory($pdo, $phone, 'user', $text);
                logIt("AUTO-REPLY diabaikan: phone=$phone pola=\"$pola\"");
                http_response_code(200); exit('OK');
            }
        }
    }
} catch (Exception $e) {
    logIt("DB ERROR: ".$e->getMessage());
    http_response_code(200); exit('OK');
}

// ── Pesan kosong TANPA media ─────────────────────────────────────────────────
// Hampir selalu ini gambar/media yang TIDAK diteruskan Wablas: field file, url,
// dan mimeType kosong sementara messageType tertulis 'text'. Dulu pesan seperti
// ini dianggap "Pesan via katalog" lalu diteruskan ke AI tanpa isi, sehingga AI
// menjawab ngawur ("sepertinya ada kendala teknis, kami sambungkan ke admin").
// Sekarang ditangani eksplisit dan jujur, dan bentuk payload-nya ikut dicatat
// supaya bisa ditelusuri ke penyedia.
if (!$isGroup
    && trim((string) ($data['message'] ?? '')) === ''
    && empty($data['file']) && empty($data['url'])
    && !isset($data['product_id']) && !isset($data['product'])
    && !$isLocation) {
    logIt("EMPTY MESSAGE: kosong tanpa media (kemungkinan gambar/lampiran tidak diteruskan). Keys: "
          . implode(',', array_keys($data)));
    $balasanKosong = "Maaf kak, pesannya belum terbaca di sistem kami 🙏\n\n"
                   . "Boleh diketik ulang ya kak. Kalau tadi mengirim gambar, coba kirim ulang lewat lampiran foto biasa ya.";
    if (!empty($cfg['bot_active'])) {
        sendWA($phone, $balasanKosong, $cfg['wablas_token'] ?? '', rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/'));
        saveHistory($pdo, $phone, 'assistant', $balasanKosong);
    }
    saveHistory($pdo, $phone, 'user', '[Lampiran tidak terbaca sistem]');
    http_response_code(200); exit('OK');
}

// Serialisasi pesan per nomor — cegah balasan geser/tabrakan state
$lockName = 'wabot_' . $phone;
$gotLock  = $pdo->query("SELECT GET_LOCK(" . $pdo->quote($lockName) . ", 25)")->fetchColumn();
if (!$gotLock) {
    logIt("LOCK TIMEOUT: $phone");
    http_response_code(200); exit('OK');
}
register_shutdown_function(function () use ($pdo, $lockName) {
    try { $pdo->query("SELECT RELEASE_LOCK(" . $pdo->quote($lockName) . ")"); } catch (\Throwable $e) {}
});
if (!empty($cfg['trial_mode'])) {
    $allowed = $cfg['trial_numbers'] ?? array();
    if (!in_array($phone, $allowed)) {
        logIt("TRIAL MODE: $phone tidak di whitelist");
        http_response_code(200); exit('OK');
    }
}

if ($isFromMe) {
    $cmdLower = strtolower(trim($text));
    // Shortcut: # = pause bot per nomor, * = play bot per nomor
    if (trim($text) === '#') {
        $nowStr = date('Y-m-d H:i:s');
        $pdo->prepare("INSERT INTO bot_paused_phones (phone, paused_by, status, created_at, updated_at) VALUES (?, 'admin', 'paused', ?, ?) ON DUPLICATE KEY UPDATE paused_by='admin', status='paused', created_at=VALUES(created_at), updated_at=VALUES(updated_at)")
            ->execute([$phone, $nowStr, $nowStr]);
        logIt("ADMIN SHORTCUT #: bot di-pause untuk nomor $phone");
        saveHistory($pdo, $phone, 'assistant', '#');
        http_response_code(200); exit('OK');
    }
    if (in_array(trim($text), array('*', '.'), true)) {
        $nowStr = date('Y-m-d H:i:s');
        $pdo->prepare("INSERT INTO bot_paused_phones (phone, paused_by, status, created_at, updated_at) VALUES (?, 'admin', 'play', ?, ?) ON DUPLICATE KEY UPDATE status='play', updated_at=VALUES(updated_at)")
            ->execute([$phone, $nowStr, $nowStr]);
        logIt("ADMIN SHORTCUT *: bot diaktifkan untuk nomor $phone");

        // Setelah diaktifkan, bot WAJIB langsung menjawab: pelajari seluruh riwayat
        // lalu balas pesan pelanggan terakhir yang belum ditanggapi. Tanpa ini '*'
        // hanya membuka pause dan pelanggan tetap tidak dapat balasan (Owner, 6 Nov 2026).
        try {
            $qLast = $pdo->prepare("SELECT content FROM bot_wa_history WHERE phone = ? AND role = 'user' ORDER BY id DESC LIMIT 1");
            $qLast->execute([$phone]);
            $pesanTerakhir = trim((string) $qLast->fetchColumn());
            if ($pesanTerakhir !== '') {
                // lepas lock sebelum memanggil diri sendiri agar tidak menunggu 25 detik
                try { $pdo->query("SELECT RELEASE_LOCK(" . $pdo->quote($lockName) . ")"); } catch (\Throwable $e) {}
                $selfUrl = 'https://istanakomputer.com/HRIS/webhook-wa?secret=' . urlencode(WEBHOOK_SECRET) . '&resume=1';
                $payload = json_encode(array(
                    'id'          => 'play-' . $phone . '-' . time(),
                    'phone'       => $phone,
                    'messageType' => 'text',
                    'message'     => $pesanTerakhir,
                    'pushName'    => 'Pelanggan',
                    'isGroup'     => false,
                ));
                $chSelf = curl_init($selfUrl);
                curl_setopt_array($chSelf, array(
                    CURLOPT_POST           => true,
                    CURLOPT_POSTFIELDS     => $payload,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT        => 120,
                    CURLOPT_CONNECTTIMEOUT => 10,
                    CURLOPT_HTTPHEADER     => array('Content-Type: application/json'),
                ));
                $balikSelf = curl_exec($chSelf);
                $kodeSelf  = curl_getinfo($chSelf, CURLINFO_HTTP_CODE);
                curl_close($chSelf);
                logIt("ADMIN SHORTCUT *: jawab-otomatis dipicu (HTTP $kodeSelf) untuk pesan terakhir: " . mb_substr($pesanTerakhir, 0, 80));
            } else {
                logIt("ADMIN SHORTCUT *: tidak ada pesan pelanggan untuk dijawab");
            }
        } catch (\Throwable $e) {
            logIt("ADMIN SHORTCUT * auto-reply gagal: " . $e->getMessage());
        }

        saveHistory($pdo, $phone, 'assistant', '#DIAKTIFKAN');
        http_response_code(200); exit('OK');
    }
    if ($cmdLower === 'pause bot') {
        $nowStr = date('Y-m-d H:i:s');
        $pdo->prepare("INSERT INTO bot_paused_phones (phone, paused_by, status, created_at, updated_at) VALUES (?, 'admin', 'paused', ?, ?) ON DUPLICATE KEY UPDATE paused_by='admin', status='paused', created_at=VALUES(created_at), updated_at=VALUES(updated_at)")
            ->execute([$phone, $nowStr, $nowStr]);
        logIt("ADMIN MSG: bot di-pause 1 jam untuk nomor $phone");
        saveHistory($pdo, $phone, 'assistant', $text);
        http_response_code(200); exit('OK');
    }
    if ($cmdLower === 'play bot') {
        $nowStr = date('Y-m-d H:i:s');
        $pdo->prepare("INSERT INTO bot_paused_phones (phone, paused_by, status, created_at, updated_at) VALUES (?, 'admin', 'play', ?, ?) ON DUPLICATE KEY UPDATE status='play', updated_at=VALUES(updated_at)")
            ->execute([$phone, $nowStr, $nowStr]);
        logIt("ADMIN MSG: bot diaktifkan kembali untuk nomor $phone");
        saveHistory($pdo, $phone, 'assistant', $text);
        http_response_code(200); exit('OK');
    }

    if (preg_match('/^(play|pause|status)\s+(628\d+|\+628\d+|08\d+)$/i', $cmdLower, $commandMatch)) {
        $targetPhone = normalizePhone($commandMatch[2]);
        $command = strtolower($commandMatch[1]);
        $token = $cfg['wablas_token'] ?? '';
        $url = rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/');

        if ($command === 'status') {
            $state = getBotConversationState($pdo, $targetPhone);
            sendWA($phone, "Status bot untuk {$targetPhone}: *{$state['state']}* ({$state['emotion']}).", $token, $url);
        } else {
            $nextState = $command === 'play' ? 'ACTIVE' : 'HUMAN_HANDOFF';
            transitionBotConversation($pdo, $targetPhone, $nextState, $command === 'play' ? 'NORMAL' : 'MEMINTA MANUSIA', 1.0, 'Diubah secara manual oleh admin', null, false, true);

            $nowStr = date('Y-m-d H:i:s');
            $legacyStatus = $command === 'play' ? 'play' : 'paused';
            $pdo->prepare("INSERT INTO bot_paused_phones (phone, paused_by, status, created_at, updated_at) VALUES (?, 'admin', ?, ?, ?) ON DUPLICATE KEY UPDATE paused_by='admin', status=VALUES(status), created_at=VALUES(created_at), updated_at=VALUES(updated_at)")
                ->execute([$targetPhone, $legacyStatus, $nowStr, $nowStr]);

            if ($command === 'play') {
                sendWA($phone, "Bot otomatis diaktifkan kembali untuk {$targetPhone}.", $token, $url);
                sendWA($targetPhone, "Halo, bot otomatis sudah diaktifkan kembali oleh admin. Silakan kirim pesan jika membutuhkan bantuan.", $token, $url, null, null, true);
            } else {
                sendWA($phone, "Bot otomatis dihentikan dan percakapan {$targetPhone} ditandai untuk penanganan admin.", $token, $url);
            }
        }

        saveHistory($pdo, $phone, 'assistant', $text);
        http_response_code(200); exit('OK');
    }

    // Simpan pesan admin ke history supaya bot bisa pelajari konteks
    if (!empty($text) && $text !== 'Pesan via katalog' && strlen($text) > 2) {
        saveHistory($pdo, $phone, 'assistant', $text);
        logIt("ADMIN MSG saved to history for $phone: " . substr($text, 0, 80));
    }
    http_response_code(200); exit('OK');
}

// ── Perintah Admin: pause bot / play bot ───────────────────────────────
$isAdmin = in_array($phone, $ADMIN_PHONES);
if ($isAdmin && $type === 'text') {
    $cmd = strtolower(trim($text));
    // Shortcut: # = pause bot per nomor chat aktif saat ini, * = play bot
    if (trim($text) === '#') {
        $nowStr = date('Y-m-d H:i:s');
        $pdo->prepare("INSERT INTO bot_paused_phones (phone, paused_by, status, created_at, updated_at) VALUES (?, 'admin', 'paused', ?, ?) ON DUPLICATE KEY UPDATE paused_by='admin', status='paused', created_at=VALUES(created_at), updated_at=VALUES(updated_at)")
            ->execute([$phone, $nowStr, $nowStr]);
        $token = $cfg['wablas_token'] ?? '';
        $url = rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/');
        sendWA($phone, "⏸️ Bot di-pause untuk nomor ini.", $token, $url);
        logIt("ADMIN SHORTCUT #: pause untuk $phone");
        http_response_code(200); exit('OK');
    }
    if (in_array(trim($text), array('*', '.'), true)) {
        $nowStr = date('Y-m-d H:i:s');
        $pdo->prepare("INSERT INTO bot_paused_phones (phone, paused_by, status, created_at, updated_at) VALUES (?, 'admin', 'play', ?, ?) ON DUPLICATE KEY UPDATE status='play', updated_at=VALUES(updated_at)")
            ->execute([$phone, $nowStr, $nowStr]);
        $token = $cfg['wablas_token'] ?? '';
        $url = rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/');
        sendWA($phone, "▶️ Bot aktif kembali untuk nomor ini.", $token, $url);
        logIt("ADMIN SHORTCUT *: play untuk $phone");
        http_response_code(200); exit('OK');
    }
    if ($cmd === 'pause bot') {
        $cfg['bot_active'] = false;
        botSaveConfig($cfg);
        $token = $cfg['wablas_token'] ?? '';
        $url   = rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/');
        sendWA($phone, "⏸️ *Bot di-PAUSE.*\nBot tidak akan membalas pesan masuk sampai kamu ketik *play bot*.", $token, $url);
        logIt("ADMIN CMD: bot di-pause oleh $phone");
        http_response_code(200); exit('OK');
    }
    if ($cmd === 'play bot') {
        $cfg['bot_active'] = true;
        botSaveConfig($cfg);
        $token = $cfg['wablas_token'] ?? '';
        $url   = rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/');
        sendWA($phone, "▶️ *Bot AKTIF kembali.*\nBot sudah mulai membalas pesan masuk.", $token, $url);
        logIt("ADMIN CMD: bot diaktifkan oleh $phone");
        http_response_code(200); exit('OK');
    }
    if ($cmd === 'status bot') {
        $status = !empty($cfg['bot_active']) ? '✅ AKTIF' : '⏸️ PAUSE';
        $token  = $cfg['wablas_token'] ?? '';
        $url    = rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/');
        sendWA($phone, "ℹ️ *Status bot saat ini: $status*", $token, $url);
        logIt("ADMIN CMD: status bot dicek oleh $phone");
        http_response_code(200); exit('OK');
    }
    if (preg_match('/^status\s+(628\d+|\+628\d+|08\d+)$/i', $cmd, $m)) {
        $targetPhone = normalizePhone($m[1]);
        $state = getBotConversationState($pdo, $targetPhone);
        $token = $cfg['wablas_token'] ?? '';
        $url = rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/');
        sendWA($phone, "Status bot untuk {$targetPhone}: *{$state['state']}* ({$state['emotion']}).", $token, $url);
        http_response_code(200); exit('OK');
    }
    // Admin ketik PLAY [nomor] untuk aktifkan bot untuk nomor tertentu
    if (preg_match('/^play\s+(628\d+|\+628\d+|08\d+)$/i', $cmd, $m)) {
        $targetPhone = preg_replace('/\D/', '', $m[1]);
        if (substr($targetPhone, 0, 1) === '0') $targetPhone = '62' . substr($targetPhone, 1);
        $nowStr = date('Y-m-d H:i:s');
        transitionBotConversation($pdo, $targetPhone, 'ACTIVE', 'NORMAL', 1.0, 'Diaktifkan kembali secara manual oleh admin', null, false, true);
        $pdo->prepare("INSERT INTO bot_paused_phones (phone, paused_by, status, created_at, updated_at) VALUES (?, 'admin', 'play', ?, ?) ON DUPLICATE KEY UPDATE status='play', updated_at=VALUES(updated_at)")
            ->execute([$targetPhone, $nowStr, $nowStr]);
            
        // Reset sewa_type dan waiting_sewa_type agar bot bertanya ulang jika nomor di-play kembali
        try {
            $pdo->prepare("DELETE FROM bot_wa_pending WHERE phone = ? AND pending_key IN ('sewa_type', 'waiting_sewa_type')")
                ->execute([$targetPhone]);
        } catch (\Exception $e) {}

        $token = $cfg['wablas_token'] ?? '';
        $url   = rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/');
        sendWA($phone, "▶️ Bot diaktifkan kembali untuk nomor *{$targetPhone}*.", $token, $url);
        sendWA($targetPhone, "Halo, bot otomatis sudah diaktifkan kembali oleh admin. Silakan kirim pesan jika membutuhkan bantuan.", $token, $url, null, null, true);
        logIt("ADMIN CMD: play untuk $targetPhone oleh $phone");
        http_response_code(200); exit('OK');
    }
    // Admin ketik PAUSE [nomor] untuk menonaktifkan bot untuk nomor tertentu selama 1 jam
    if (preg_match('/^pause\s+(628\d+|\+628\d+|08\d+)$/i', $cmd, $m)) {
        $targetPhone = preg_replace('/\D/', '', $m[1]);
        if (substr($targetPhone, 0, 1) === '0') $targetPhone = '62' . substr($targetPhone, 1);
        $nowStr = date('Y-m-d H:i:s');
        transitionBotConversation($pdo, $targetPhone, 'HUMAN_HANDOFF', 'MEMINTA MANUSIA', 1.0, 'Diambil alih secara manual oleh admin', null, false, true);
        $pdo->prepare("INSERT INTO bot_paused_phones (phone, paused_by, status, created_at, updated_at) VALUES (?, 'admin', 'paused', ?, ?) ON DUPLICATE KEY UPDATE paused_by='admin', status='paused', created_at=VALUES(created_at), updated_at=VALUES(updated_at)")
            ->execute([$targetPhone, $nowStr, $nowStr]);
        $token = $cfg['wablas_token'] ?? '';
        $url   = rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/');
        sendWA($phone, "⏸️ Bot di-pause 1 jam untuk nomor *{$targetPhone}*.", $token, $url);
        logIt("ADMIN CMD: pause untuk $targetPhone oleh $phone");
        http_response_code(200); exit('OK');
    }
}

if (!$isFromMe && !$isGroup) {
    // $token/$url di blok perintah admin di atas masing-masing keluar dengan exit(),
    // jadi di sini keduanya belum tentu terisi — dipakai oleh balasan maaf-marah &
    // notifikasi admin di bawah (kalau kosong: "Undefined variable" + kirim gagal).
    $token = $token ?? ($cfg['wablas_token'] ?? '');
    $url   = $url ?? rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/');
    $storedState = getBotConversationState($pdo, $phone);
    if (in_array($storedState['state'], ['PAUSED_EMOTION', 'STOP_REQUESTED', 'HUMAN_HANDOFF'], true)) {
        // (1) State tidak boleh menyandera pelanggan selamanya. PAUSED_EMOTION &
        //     HUMAN_HANDOFF dilepas sendiri setelah 60 menit sehingga percakapan
        //     kembali dilayani bot; STOP_REQUESTED (minta jangan dibalas) tetap dihormati.
        $stamp = (string) ($storedState['updated_at'] ?? '');
        $stampTs = $stamp !== '' ? strtotime($stamp) : false;
        // Bila updated_at tidak ikut terambil (kolom tidak di-SELECT / NULL), umurnya
        // tak diketahui — dan state lama TIDAK boleh menyandera pelanggan selamanya.
        $umurDetik = $stampTs !== false ? (time() - (int) $stampTs) : 0;
        $umurTeks  = $stampTs !== false ? round($umurDetik / 60) . ' menit' : 'tidak diketahui';
        if ($storedState['state'] !== 'STOP_REQUESTED' && ($stampTs === false || $umurDetik > 3600)) {
            transitionBotConversation($pdo, $phone, 'ACTIVE', 'Pulih otomatis', 1.0,
                'State ' . $storedState['state'] . ' kedaluwarsa setelah ' . $umurTeks, null, false, true);
            logIt("AUTOMATION AUTO-RESUME: phone=$phone state={$storedState['state']} umur={$umurDetik}s");
        } else {
            if ($text !== '') {
                saveHistory($pdo, $phone, 'user', $text);
            }
            logIt("AUTOMATION BLOCKED: phone=$phone state={$storedState['state']}");

            // (2) Pelanggan yang marah/kecewa TIDAK boleh dibiarkan tanpa jawaban:
            //     minta maaf + janji evaluasi, dan admin diberi tahu (satu kali per
            //     pesan marah — supaya tidak ada keluhan yang menguap tanpa jejak).
            if (preg_match('/\b(marah|kesal|kecewa|parah|mengecewakan|komplain|keluhan|tidak profesional|gimana sih|kok bisa)\b/ui', (string) $text)) {
                try {
                    // allowBlockedConversation=true: balasan ini WAJIB lolos walau state
                    // pelanggan terkunci — kalau tidak, penjaga sendWA() menelannya dan
                    // pelanggan marah tetap tidak dapat jawaban apa pun.
                    sendWA($phone, "Mohon maaf sekali kak 🙏 keluhan Kakak sudah kami catat dan akan kami evaluasi, admin kami hubungi sekarang ya.", $token, $url, null, null, true);
                    foreach ($ADMIN_PHONES as $p) {
                        sendWA($p, "⚠️ Pelanggan marah (state {$storedState['state']}): $phone\n\"" . mb_substr((string) $text, 0, 160) . "\"\nBot sudah minta maaf & janji evaluasi — mohon ditindaklanjuti.", $token, $url);
                    }
                    logIt("MARAH SAAT TERKUNCI: phone=$phone state={$storedState['state']} — minta maaf + admin diberi tahu");
                } catch (\Throwable $e) {
                    logIt("[SEND GAGAL] maaf-marah $phone: " . $e->getMessage());
                }
            }
            http_response_code(200); exit('OK');
        }
    }

    // ── Permintaan ADMIN MANUSIA / LIVE AGENT (arahan Owner 27 Nov 2026) ──────
    // Dihitung SEBELUM semua gerbang (emosi, onboarding sewa, katalog, install):
    // pelanggan yang minta dihubungkan ke orang asli tidak boleh ditahan template.
    // Bukti lapangan 27 Nov: "bisa hubungkan dengan life agent??" dijawab
    // "Pribadi atau Perusahaan?", dan "kenapa yang jawab bot mulu" dijawab
    // permintaan maaf tanpa disambungkan ke admin.
    $GLOBALS['_bot_wa_minta_admin'] = (bool) preg_match(
        '/\b(live\s*agent|life\s*agent|agent|agen|manusia|orang\s*asli|cs\s*(asli|manusia|beneran|real)|admin\s*(asli|manusia|beneran)|bukan\s*bot|jangan\s*bot)\b/i',
        trim((string) $text)
    ) || (bool) preg_match(
        '/\b(hubungkan|sambungkan|alihkan|teruskan|ngobrol|chat)\b.{0,25}\b(admin|agent|agen|manusia|cs)\b/i',
        trim((string) $text)
    );
    if ($GLOBALS['_bot_wa_minta_admin']) {
        logIt("MINTA ADMIN MANUSIA terdeteksi (gerbang onboarding & template dilewati)");
    }

    try {
        $emotionHistory = getHistory($pdo, $phone, 20);
    } catch (\Throwable $e) {
        logIt("EMOTION HISTORY ERROR: " . $e->getMessage());
        $emotionHistory = [];
    }
    $emotionAnalysis = WhatsAppEmotionDetector::analyze(($teksAsli ?? '') !== '' ? $teksAsli : (string) $text, $emotionHistory);
    $GLOBALS['_bot_wa_caution_mode'] = $storedState['state'] === 'CAUTION' || $emotionAnalysis['state'] === 'CAUTION';
    $messageIdForState = $data['id'] ?? $data['message_id'] ?? $data['msg_id'] ?? null;

    if (in_array($emotionAnalysis['action'], ['stop', 'pause', 'handoff'], true)) {
        if ($text !== '') {
            saveHistory($pdo, $phone, 'user', $text);
        }

        $stateUpdate = transitionBotConversation(
            $pdo,
            $phone,
            $emotionAnalysis['state'],
            $emotionAnalysis['emotion'],
            $emotionAnalysis['confidence'],
            $emotionAnalysis['reason'],
            $messageIdForState,
            $emotionAnalysis['action'] === 'pause',
            false
        );

        if ($emotionAnalysis['action'] === 'pause' && $stateUpdate['send_apology']) {
            // Pelanggan yang minta admin manusia ("kenapa yang jawab bot mulu")
            // dijawab janji sambung ke admin, bukan sekadar permintaan maaf.
            $apology = !empty($GLOBALS['_bot_wa_minta_admin'])
                ? "Oke kak, sebentar ya kami sambungkan ke admin 🙏"
                : "Baik, mohon maaf ya Pak/Bu jika respons kami kurang sesuai. Saya tidak akan melanjutkan pesan otomatis terlebih dahulu.";
            if (!empty($cfg['bot_active']) && sendWA($phone, $apology, $cfg['wablas_token'] ?? '', rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/'), null, null, true) === 200) {
                saveHistory($pdo, $phone, 'assistant', $apology);
            }
            if (!empty($GLOBALS['_bot_wa_minta_admin'])) {
                try {
                    BotHandoffAntrean::catat($pdo, $phone, $text, BotHandoffAntrean::JENIS_MINTA_ADMIN, $data['pushName'] ?? null);
                } catch (\Throwable $e) {
                    logIt("ANTREAN MINTA ADMIN (emosi): gagal mencatat: " . $e->getMessage());
                }
            }
            sendWA(GRUP_TIM_ISKOM_JID, "Pelanggan memerlukan perhatian admin.\nNomor: https://wa.me/{$phone}\nEmosi: {$emotionAnalysis['emotion']}\nPesan: " . mb_substr($text, 0, 250), $cfg['wablas_token'] ?? '', rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/'));
        } elseif ($emotionAnalysis['action'] === 'handoff') {
            $token = $cfg['wablas_token'] ?? '';
            $url = rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/');
            sendWA(GRUP_TIM_ISKOM_JID, "Permintaan admin baru.\nNomor: https://wa.me/{$phone}\nPesan: " . mb_substr($text, 0, 250), $token, $url);
            $handoffReply = "Baik, saya hentikan respons otomatis. Permintaan berbicara dengan admin sudah saya tandai untuk ditindaklanjuti.";
            if (!empty($cfg['bot_active']) && sendWA($phone, $handoffReply, $token, $url, null, null, true) === 200) {
                saveHistory($pdo, $phone, 'assistant', $handoffReply);
            }
        }

        logIt("EMOTION STATE: phone=$phone emotion={$emotionAnalysis['emotion']} state={$emotionAnalysis['state']} confidence={$emotionAnalysis['confidence']}");
        http_response_code(200); exit('OK');
    }

    $stateToPersist = $emotionAnalysis['state'] === 'CAUTION' ? 'CAUTION' : 'ACTIVE';
    transitionBotConversation(
        $pdo,
        $phone,
        $stateToPersist,
        $emotionAnalysis['emotion'],
        $emotionAnalysis['confidence'],
        $emotionAnalysis['reason'],
        $messageIdForState,
        false,
        false
    );

    if ($emotionAnalysis['action'] === 'clarify') {
        $clarification = "Maaf, sepertinya jawaban saya belum menjawab yang Kakak butuhkan. Bagian mana yang ingin saya jelaskan lagi?";
        // Pagar: pengiriman di cabang ini pernah meledak SEBELUM baris "SEND" tercatat
        // dan webhook membalas HTTP 500 (pesan pelanggan hilang tanpa jejak, 12 Okt 06:31 WIB).
        // Kegagalan kirim tidak boleh lagi mematikan webhook; penyebabnya dicatat lengkap
        // (pesan + berkas + baris) supaya terbaca dari endpoint ?log=.
        $clarifyTerkirim = false;
        try {
            $clarifyTerkirim = (sendWA($phone, $clarification, $cfg['wablas_token'] ?? '', rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/')) === 200);
        } catch (\Throwable $e) {
            logIt('[SEND GAGAL] clarify ' . $phone . ': ' . $e->getMessage() . ' di ' . basename($e->getFile()) . ':' . $e->getLine());
        }
        if ($clarifyTerkirim) {
            saveHistory($pdo, $phone, 'user', $text);
            saveHistory($pdo, $phone, 'assistant', $clarification);
            http_response_code(200); exit('OK');
        }
        // Kirim gagal: jangan exit dan jangan menelan pesan pelanggan — lanjutkan alur normal
        // supaya pelanggan tetap menerima jawaban (baris user disimpan oleh alur normal).
        logIt('CLARIFY: pengiriman gagal - pesan dilanjutkan ke alur normal');
    }

    if ($emotionAnalysis['action'] === 'respond_cautiously') {
        $acknowledgement = "Baik, silakan dipertimbangkan dulu. Kami tidak akan mendesak. Jika nanti ada yang ingin ditanyakan, kami siap membantu.";
        $cautiousTerkirim = false;
        try {
            $cautiousTerkirim = (sendWA($phone, $acknowledgement, $cfg['wablas_token'] ?? '', rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/')) === 200);
        } catch (\Throwable $e) {
            logIt('[SEND GAGAL] respond_cautiously ' . $phone . ': ' . $e->getMessage() . ' di ' . basename($e->getFile()) . ':' . $e->getLine());
        }
        if ($cautiousTerkirim) {
            saveHistory($pdo, $phone, 'user', $text);
            saveHistory($pdo, $phone, 'assistant', $acknowledgement);
            http_response_code(200); exit('OK');
        }
        logIt('RESPOND_CAUTIOUSLY: pengiriman gagal - pesan dilanjutkan ke alur normal');
    }
}

// ── Cek bot_active — jika pause, skip semua pesan non-admin ────────────
if ($cfg['bot_active'] === false && !$isAdmin) {
    logIt("BOT PAUSED: pesan dari $phone diabaikan");
    http_response_code(200); exit('OK');
}

// ── Cek pause per nomor (auto-resume setelah 60 menit untuk admin, 15 menit untuk sistem) ──
$stmtPaused = $pdo->prepare("SELECT id, status, created_at, paused_by FROM bot_paused_phones WHERE phone = ?");
$stmtPaused->execute([$phone]);
$pausedRow = $stmtPaused->fetch(PDO::FETCH_ASSOC);
if ($pausedRow && $pausedRow['status'] === 'paused') {
    // JIKA DI-STOP KARENA EMOSI/MARAH/KESAL (#5839) ATAU CRM LEAD: WAJIB 100% STOP BOT! Tidak ada auto-resume.
    if (($pausedRow['paused_by'] ?? '') === 'angry' || ($pausedRow['paused_by'] ?? '') === 'crm_lead') {
        logIt("PHONE PAUSED ({$pausedRow['paused_by']} 100% STOP): pesan dari $phone diabaikan total. Bot nonaktif sampai diaktifkan manual oleh admin.");
        http_response_code(200); exit('OK');
    }

    $pausedAt  = new DateTime($pausedRow['created_at']);
    $now       = new DateTime();
    $diffMins  = ($now->getTimestamp() - $pausedAt->getTimestamp()) / 60;

    // Durasi pause: 60 menit jika manual oleh admin, 15 menit jika otomatis oleh sistem/customer.
    // Khusus pelanggan yang MEMINTA berhenti dibalas: 6 jam, dan tidak boleh
    // dibangunkan oleh auto-resume "pertanyaan produktif" di bawah.
    $maxPauseMins = ($pausedRow['paused_by'] === 'admin') ? 60 : 15;
    if (($pausedRow['paused_by'] ?? '') === 'customer_silence') {
        $maxPauseMins = 360;
    }

    // Smart auto-unpause jika customer menanyakan topik produktif sewa/spesifikasi (langsung unpause tanpa tunggu 5 menit jika bukan pause admin)
    $isProductiveQuery = preg_match('/(sewa|harga|berapa|spek|spesifikasi|ready|laptop|unit|syarat|dokumen|jaminan|i3|i5|i7|bisa)/i', (string)$text);
    if ($isProductiveQuery && $pausedRow['paused_by'] !== 'admin' && $pausedRow['paused_by'] !== 'customer_silence') {
        $diffMins = 999; // trigger auto-resume
    }

    if ($diffMins < $maxPauseMins) {
        logIt("PHONE PAUSED: pesan dari $phone diabaikan ({$diffMins} menit, limit {$maxPauseMins} menit)");
        http_response_code(200); exit('OK');
    } else {
        $nowStr = date('Y-m-d H:i:s');
        $pdo->prepare("UPDATE bot_paused_phones SET status = 'play', updated_at = ? WHERE phone = ?")
            ->execute([$nowStr, $phone]);
        logIt("PHONE PAUSE EXPIRED: $phone aktif kembali setelah {$diffMins} menit (status set to play)");
        logIt("PHONE RESUME: $phone aktif kembali");
    }
}

// ── Grup tim ISKOM untuk notifikasi komplain ─────────────────────────────
// Satu tempat saja: blok lama (notifikasi "ada chat perlu dibalas") dan blok
// baru (pelanggan minta admin / minta jangan dibalas) memakai fungsi ini,
// supaya kalau grupnya berubah cukup ubah di sini. JID boleh ditulis dengan
// atau tanpa akhiran @g.us — jembatan gateway menambahkan akhiran itu sendiri.
//
// Cara memastikan grup mana yang benar (jangan menebak dari nama — ada dua grup
// bernama "ISKOM SARANA NUSANTARA", yang satu hanya berisi 1 anggota):
//   curl -s -H "X-Api-Key: $KEY" http://127.0.0.1:3002/api/default/groups
// Grup tim yang benar = "ISKOM SARANA NUSANTARA" dengan 22 anggota (jangan
// memakai /api/default/chats/<jid> untuk memeriksa: alamat itu selalu 404).
function grupTimWa(): string
{
    return '120363407269753786';
}

// ── Pelanggan minta JANGAN dibalas lagi ─────────────────────────────────
// Kejadian nyata (11 Okt 19:56 WIB, nomor ...14416): pelanggan menulis
// "jgn bales lagi" tetapi bot tetap membalas "Siap kak 🙏" dan "Oke kak,
// sebentar ya kami sambungkan ke admin", sehingga pelanggan makin marah dan
// menulis "mana admin" dua kali. Untuk permintaan seperti ini bot harus
// BENAR-BENAR diam: tidak ada balasan sama sekali, 6 jam, dan admin dikabari.
$teksMasuk = (string) $text;
$mintaDiam =
    preg_match('/\b(jangan|jgn|jd|gausah|ga ?usaha?h?|gak ?usah|tdk ?usah|tidak ?usah)\b.{0,20}\b(bales|balas|jawab|chat|respon|reply|komen)\b/i', $teksMasuk)
    || preg_match('/\b(bales|balas|jawab|chat)\b.{0,12}\b(jangan|jgn|stop|dimatikan|dimatiin)\b/i', $teksMasuk)
    || preg_match('/^\s*(stop|diam|jangan bales|jgn bales|jangan balas|jgn balas|jangan chat|jgn chat)[\s!.,]*$/i', $teksMasuk);
if ($mintaDiam && !$isAdmin) {
    $nowDiam = date('Y-m-d H:i:s');
    $pdo->prepare("INSERT INTO bot_paused_phones (phone, paused_by, status, created_at, updated_at) VALUES (?, 'customer_silence', 'paused', ?, ?) ON DUPLICATE KEY UPDATE paused_by='customer_silence', status='paused', created_at=VALUES(created_at), updated_at=VALUES(updated_at)")
        ->execute([$phone, $nowDiam, $nowDiam]);
    logIt("CUSTOMER MINTA DIAM: $phone — bot dimatikan 6 jam, TANPA balasan (tanpa 'Siap kak')");
    // Grup tim ikut diberi tahu supaya ada manusia yang mengambil alih.
    sendWA(
        GRUP_TIM_ISKOM_JID,
        "🔇 *Pelanggan minta jangan dibalas lagi*\nNomor: wa.me/{$phone}\nPesan: \"" . mb_substr($teksMasuk, 0, 160) . "\"\n\nBot saya matikan 6 jam untuk nomor ini. Mohon diambil alih manual; setelah selesai ketik *play bot* di chat itu.",
        $cfg['wablas_token'] ?? '',
        rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/')
    );
    foreach ($ADMIN_PHONES as $adminPhoneDiam) {
        sendWA(
            $adminPhoneDiam,
            "🔇 *Pelanggan minta jangan dibalas lagi*\n\nNomor: wa.me/{$phone}\nPesan: \"" . mb_substr($teksMasuk, 0, 180) . "\"\n\nBot saya matikan 6 jam untuk nomor ini — pelanggan minta admin, jadi mohon diambil alih manual. Setelah selesai, ketik *play bot* di chat itu untuk menghidupkan bot lagi.",
            $cfg['wablas_token'] ?? '',
            rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/')
        );
    }
    http_response_code(200);
    exit('OK');
}

// ── Cek Blacklist dari bot_config.json ─────────────────────────────────
$blacklist = $cfg['blacklist_numbers'] ?? [];
if (!empty($blacklist)) {
    $phoneSuffix = substr($phone, -9);
    foreach ($blacklist as $bl) {
        $blClean = preg_replace('/\D/', '', $bl);
        if (substr($blClean, -9) === $phoneSuffix) {
            logIt("BLACKLIST: $phone diabaikan (cocok dengan $blClean)");
            http_response_code(200);
            exit('OK');
        }
    }
}

// ── Cek nomor Quick Send (ci_qs_contacts) — nomor internal/kontak Quick Send, jangan dibalas bot ──
try {
    $phoneSuffix9 = substr($phone, -9);
    $stmtQs = $pdo->query("SELECT no_hp FROM ci_qs_contacts WHERE is_active = 1");
    $qsHits = $stmtQs->fetchAll(PDO::FETCH_COLUMN);
    foreach ($qsHits as $qsRaw) {
        foreach (preg_split('/[,;\n]+/', (string)$qsRaw) as $qsOne) {
            $qsClean = preg_replace('/\D/', '', $qsOne);
            if ($qsClean !== '' && substr($qsClean, -9) === $phoneSuffix9) {
                logIt("QUICKSEND CONTACT: $phone diabaikan (cocok dengan $qsClean di ci_qs_contacts)");
                http_response_code(200);
                exit('OK');
            }
        }
    }
} catch (\Throwable $e) {
    logIt("QUICKSEND CHECK ERROR: " . $e->getMessage());
}

// ── Cek Debitur Hutang Aktif (ci_rental_debts) — jangan dibalas bot (#5621) ──
// Hanya nomor yang memiliki hutang sewa aktif belum lunas yang tidak dilayani bot
try {
    $cleanPhone = preg_replace('/\D/', '', (string)$phone);
    $phoneSuf9  = (strlen($cleanPhone) >= 9) ? substr($cleanPhone, -9) : $cleanPhone;
    $phoneSuf8  = (strlen($cleanPhone) >= 8) ? substr($cleanPhone, -8) : $cleanPhone;

    $stmtDebt = $pdo->query("
        SELECT r.nama_pribadi, r.whatsapp, r.emergency_contact_number 
        FROM ci_rental_debts d 
        JOIN ci_rentals r ON r.rental_id = d.rental_id 
        WHERE d.status != 'lunas' 
          AND ((r.whatsapp IS NOT NULL AND r.whatsapp != '') OR (r.emergency_contact_number IS NOT NULL AND r.emergency_contact_number != ''))
    ");
    while ($dRow = $stmtDebt->fetch(PDO::FETCH_ASSOC)) {
        foreach ([$dRow['whatsapp'], $dRow['emergency_contact_number']] as $dRaw) {
            if (empty($dRaw)) continue;
            foreach (preg_split('/[,;\/\n]+/', (string)$dRaw) as $dOne) {
                $dClean = preg_replace('/\D/', '', $dOne);
                if (strlen($dClean) >= 8) {
                    if (substr($dClean, -9) === $phoneSuf9 || substr($dClean, -8) === $phoneSuf8 || $dClean === $cleanPhone) {
                        $debtorName = trim($dRow['nama_pribadi'] ?? '');
                        logIt("DEBTOR CONTACT: $phone diabaikan (memiliki hutang aktif di ci_rental_debts: $debtorName)");
                        http_response_code(200);
                        exit('OK');
                    }
                }
            }
        }
    }
} catch (\Throwable $e) {
    logIt("DEBTOR CHECK ERROR: " . $e->getMessage());
}

$token    = $cfg['wablas_token']     ?? '';
$url      = rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/');
$prov     = $cfg['provider']         ?? 'groq';
$provCfg  = $cfg['providers'][$prov] ?? array();
$apiKey   = $provCfg['api_key']      ?? '';
$model    = $provCfg['model']        ?? '';
$endpoint = $provCfg['endpoint']     ?? '';

// Save history immediately to prevent concurrency/forgetting issues
if (!$isGroup && !empty($text) && !$isFromMe) {
    saveHistory($pdo, $phone, 'user', $text);
}



// Check if the incoming message contains an invoice number (starts with INV followed by alphanumeric characters)
$rentalByInvoice = null;
if (preg_match('/(INV[A-Z0-9]+)/i', $text, $matches)) {
    $invoice_number = strtoupper($matches[1]);
    try {
        $stmt = $pdo->prepare(
            "SELECT nama_pribadi, whatsapp, status, invoice_date, invoice_due_date, lama_sewa, harga_harian, invoice_number, status_pembayaran, payment_status
             FROM ci_rentals
             WHERE invoice_number = ?
             LIMIT 1"
        );
        $stmt->execute([$invoice_number]);
        $rentalByInvoice = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($rentalByInvoice) {
            $rentalByInvoice['_source'] = 'ci_rentals';
            logIt("Invoice matched in message: $invoice_number, customer=" . $rentalByInvoice['nama_pribadi']);
        } else {
            logIt("Invoice matched in message but not found in DB: $invoice_number");
        }
    } catch (Exception $e) {
        logIt("Error querying rental by invoice: " . $e->getMessage());
    }
}

$customer = $rentalByInvoice ?: getCustomer($pdo, $phone);
$customerName = $customer ? ($customer['nama_pribadi'] ?? $customer['nama_penanggung_jawab'] ?? 'ADA') : 'BARU';
logIt("Customer: $customerName");

$expUserId = isExpensePhone($phone, $EXPENSE_PHONES);
// Nomor staf/HR internal bukan calon penyewa laptop — lihat isStafInternalPhone().
$isStafInternal = $this->isStafInternalPhone($pdo, $phone);

// ── PILIH SEWA PRIBADI / PERUSAHAAN FLOW ────────────────────────────────────
if ($expUserId === false && !$isAdmin && !$isStafInternal) {
    // 1. Cek apakah sewa_type sudah tersimpan di bot_wa_pending
    $sewaType = expGetPending($pdo, $phone, 'sewa_type');

    // Jika belum ada pilihan sewa_type, cek apakah dia customer lama
    if ($sewaType === null && $customer) {
        if (($customer['_source'] ?? '') === 'ci_rentals') {
            $sewaType = (strtolower($customer['jenis_sewa'] ?? '') === 'perusahaan') ? 'perusahaan' : 'pribadi';
        } else {
            $sewaType = 'perusahaan';
        }
        // Simpan agar ke depan tidak perlu query/tanya lagi
        expSavePending($pdo, $phone, $sewaType, 'sewa_type');
    }

    // Jika sewa_type masih null (client baru / belum memilih).
    // Untuk GRUP yang dilayani agen, gerbang ini DILEWATI: grup bukan pelanggan
    // sewa. Bukti lapangan: setiap "@bagas" di grup dijawab template "Pribadi
    // atau Perusahaan?" (log: PENDING GET key=waiting_sewa_type found=YES lalu
    // SEND) sehingga AI tidak pernah dipanggil dan agen tampak menawarkan sewa.
    if ($sewaType === null && !$isGroupDilayani && empty($GLOBALS['_bot_wa_minta_admin'])) {
        $waitingSewaType = expGetPending($pdo, $phone, 'waiting_sewa_type');

        // ── Deteksi pertanyaan nyata & riwayat obrolan ──────────────────────
        // Sebab nyata (laporan 24 Okt 2026): pelanggan yang di tengah chat
        // menanyakan spek/harga/ketersediaan ("Ada i5?", "Bisa antar ke GOR?")
        // tetap dibalas template "pribadi atau perusahaan" lalu exit('OK'),
        // sehingga pertanyaannya tidak pernah dijawab AI dan percakapan terasa
        // di-reset. Pertanyaan seperti itu harus dilewatkan ke AI.
        $jawaban = trim(strtolower((string) $text));
        // Pencocokan sengaja longgar (stems, tanpa \b di akhir) supaya "harganya",
        // "stoknya", "sewanya" tetap terdeteksi sebagai pertanyaan nyata.
        $isPertanyaanSpesifik = (bool) preg_match('/\b(i3|i5|i7|i9|ram|ssd|hdd|vga|gpu)\b/iu', $jawaban)
            || (bool) preg_match('/spek|spesifikasi|harga|price|biaya|tarif|sewa|rental|ready|stok|tersedia|unit|antar|kirim|ongkir|deposit|nego|diskon|promo|booking|pesan|berapa|murah|gaming|editing|desain|kantor|sekolah|kuliah|ujian|zoom|meeting|instal|install|aplikasi|software|autocad|blender|photoshop|corel|sketchup|office|excel|word/iu', $jawaban)
            || (bool) preg_match('/\d+\s*(gb|tb|hari|minggu|bulan|jt|juta|rb|ribu)/iu', $jawaban);

        // Nomor yang sudah pernah mengobrol bukan pendatang baru: jangan ditanya
        // ulang dari nol hanya karena pending sewa_type hilang/kedaluwarsa.
        // Catatan: pesan yang sedang diproses sudah tersimpan di bot_wa_history
        // (saveHistory di atas gerbang), jadi yang dihitung hanya pesan lama > 1 menit.
        $sudahPernahChat = false;
        try {
            $stmtChat = $pdo->prepare("SELECT COUNT(*) FROM bot_wa_history WHERE phone = ? AND role = 'user' AND created_at < NOW() - INTERVAL 1 MINUTE");
            $stmtChat->execute([$phone]);
            $sudahPernahChat = ((int) $stmtChat->fetchColumn()) > 0;
        } catch (\Exception $e) {
            logIt("SEWA TYPE GATE: gagal cek riwayat chat — " . $e->getMessage());
        }

        if ($waitingSewaType === null) {
            if ($sudahPernahChat || $isPertanyaanSpesifik || $type !== 'text') {
                // Pelanggan lama / sudah bertanya hal spesifik / mengirim gambar:
                // jangan tahan di gerbang. Pakai default pribadi lalu jawab via AI.
                $sewaType = 'pribadi';
                expSavePending($pdo, $phone, 'pribadi', 'sewa_type');
                logIt("SEWA TYPE GATE: dilewati (riwayat=" . ($sudahPernahChat ? 'ya' : 'tidak')
                    . ", pertanyaan_spesifik=" . ($isPertanyaanSpesifik ? 'ya' : 'tidak')
                    . ", type=$type) -> default pribadi, lanjut AI");
            } else {
                // Pendatang baru yang hanya menyapa: tanya sekali.
                // Sapaan divariasikan (bukan satu template yang selalu sama) dan tanpa
                // simbol markdown — permintaan Owner 15 Okt 2026 (gaya manusia).
                $replyMsg = BalasanManusia::pilih(sapaanWaktuList())
                          . "\n\nMau sewa laptop buat kebutuhan pribadi atau perusahaan/kantor nih kak? (ketik pilihannya ya)";
                sendWA($phone, $replyMsg, $token, $url);
                saveHistory($pdo, $phone, 'assistant', $replyMsg);
                expSavePending($pdo, $phone, 'waiting', 'waiting_sewa_type');
                http_response_code(200); exit('OK');
            }
        } else {
            // Sedang menunggu jawaban
            $jawaban = trim(strtolower($text));
            $isPribadi = (strpos($jawaban, 'pribadi') !== false || $jawaban === '1' || strpos($jawaban, 'perorangan') !== false || strpos($jawaban, 'sendiri') !== false || strpos($jawaban, 'personal') !== false);
            // Catatan: 'pt' dan 'cv' dihapus karena terlalu pendek dan bisa false-positive (e.g. 'laptop' mengandung 'pt')
            $isPerusahaan = (!$isPribadi) && (strpos($jawaban, 'perusahaan') !== false || $jawaban === '2' || strpos($jawaban, 'kantor') !== false || strpos($jawaban, 'bisnis') !== false || strpos($jawaban, 'company') !== false || strpos($jawaban, 'instansi') !== false || strpos($jawaban, 'korporat') !== false);

            // Sapaan atau niat sewa yang jelas TIDAK boleh menyandera pelanggan di
            // gerbang ini. Sebelumnya jawaban tak dikenal ditanya ulang tanpa batas,
            // sehingga pelanggan hanya menerima template yang sama berulang kali dan
            // tidak pernah bisa masuk alur (terbukti: 7 balasan template berturut-turut).
            $isSapaanAtauNiat = (bool) preg_match('/\b(halo|hallo|hai|hei|hi|min|permisi|kak|bos|assalamualaikum|salam)\b/iu', $jawaban)
                || strpos($jawaban, 'mau sewa') !== false
                || strpos($jawaban, 'mau nyewa') !== false
                || strpos($jawaban, 'mau tanya') !== false
                || strpos($jawaban, 'mau nanya') !== false
                || $jawaban === 'sewa';

            if (!$isPribadi && !$isPerusahaan && $isSapaanAtauNiat) {
                $isPribadi = true;   // lanjutkan alur normal, jangan tahan pelanggan
                logIt("SEWA TYPE GATE: sapaan/niat sewa diterima sebagai Pribadi (phone=$phone)");
            }

            if (!$isPribadi && !$isPerusahaan) {
                if ($isPertanyaanSpesifik || $sudahPernahChat) {
                    // Bukan jawaban pribadi/perusahaan, tapi jelas pertanyaan nyata
                    // atau dari pelanggan lama: jangan tahan, defaultkan Pribadi.
                    $isPribadi = true;
                    logIt("SEWA TYPE GATE: jawaban tak dikenal tapi pertanyaan spesifik/riwayat -> Pribadi, lanjut AI (phone=$phone)");
                } else {
                    // Sudah pernah sekali tidak dipahami -> lepas gerbangnya, jangan
                    // menahan pelanggan. Jawaban tak dikenal tidak boleh memblokir chat.
                    $percobaan = expGetPending($pdo, $phone, 'sewa_type_gate_try');
                    $percobaan = is_scalar($percobaan) ? (int) $percobaan : 0;
                    if ($percobaan >= 1) {
                        expClearPending($pdo, $phone, 'sewa_type_gate_try');
                        $isPribadi = true;
                        logIt("SEWA TYPE GATE: dilepas setelah jawaban tak dikenal ke-2 (phone=$phone)");
                    } else {
                        expSavePending($pdo, $phone, '1', 'sewa_type_gate_try');
                    }
                }
            } else {
                expClearPending($pdo, $phone, 'sewa_type_gate_try');
            }

            if ($isPribadi) {
                // Pilih Pribadi -> simpan sewa_type dan hapus waiting status.
                // PENTING: jangan kirim template lalu exit('OK'). Pesan pelanggan
                // (mis. "pribadi, tapi ada i5?") harus diteruskan ke AI agar dijawab
                // langsung; template konfirmasi dulu membuat chat terasa di-reset.
                expClearPending($pdo, $phone, 'waiting_sewa_type');
                expClearPending($pdo, $phone, 'sewa_type_gate_try');
                expSavePending($pdo, $phone, 'pribadi', 'sewa_type');
                $sewaType = 'pribadi';
                logIt("SEWA TYPE GATE: Pribadi tersimpan -> lanjut ke AI (phone=$phone)");
            } elseif ($isPerusahaan) {
                // Pilih Perusahaan -> Simpan sewa_type dan arahkan ke WA admin perusahaan
                expClearPending($pdo, $phone, 'waiting_sewa_type');
                expSavePending($pdo, $phone, 'perusahaan', 'sewa_type');

                // Arahkan ke nomor WA 0895384314416
                $replyMsg = "Baik kak! Untuk penyewaan atas nama perusahaan/kantor, mohon hubungi admin khusus kami melalui WhatsApp di nomor berikut ya kak:\n\n👉 https://wa.me/62895384314416 (0895-3843-14416) 🙏😊";
                sendWA($phone, $replyMsg, $token, $url);
                saveHistory($pdo, $phone, 'assistant', $replyMsg);

                // Pause bot agar tidak mengganggu proses admin
                $nowStr = date('Y-m-d H:i:s');
                $pdo->prepare("INSERT INTO bot_paused_phones (phone, paused_by, status, created_at, updated_at) VALUES (?, 'customer', 'paused', ?, ?) ON DUPLICATE KEY UPDATE status='paused', created_at=VALUES(created_at), updated_at=VALUES(updated_at)")
                    ->execute([$phone, $nowStr, $nowStr]);

                http_response_code(200); exit('OK');
            } else {
                // Jawaban tidak valid, tanyakan ulang
                $replyMsg = "Mohon maaf kak, untuk melanjutkan mohon konfirmasi terlebih dahulu: Kakak ingin sewa untuk kebutuhan pribadi atau perusahaan/kantor? 😊";
                sendWA($phone, $replyMsg, $token, $url);
                saveHistory($pdo, $phone, 'assistant', $replyMsg);
                http_response_code(200); exit('OK');
            }
        }
    } else {
        // Jika sudah ada pilihan sewa_type = perusahaan, arahkan ulang jika mereka chat lagi
        // Tapi jika client mengetik 'pribadi', izinkan mereka ganti ke pribadi
        if ($sewaType === 'perusahaan') {
            $jawabanCek = trim(strtolower($text));
            $inginGantiPribadi = (strpos($jawabanCek, 'pribadi') !== false || $jawabanCek === '1' || strpos($jawabanCek, 'perorangan') !== false || strpos($jawabanCek, 'personal') !== false || strpos($jawabanCek, 'sendiri') !== false);
            if ($inginGantiPribadi) {
                // Client mau ganti ke pribadi
                expSavePending($pdo, $phone, 'pribadi', 'sewa_type');
                $replyMsg = "Baik kak, kami ubah ke sewa Pribadi ya. Ada yang bisa kami bantu? Silakan tanya spek laptop, harga sewa, atau mau langsung booking? 😊";
                sendWA($phone, $replyMsg, $token, $url);
                saveHistory($pdo, $phone, 'assistant', $replyMsg);
                http_response_code(200); exit('OK');
            }
            $replyMsg = "Kak, untuk penyewaan perusahaan/kantor, silakan langsung hubungi admin kami di WhatsApp berikut ya:\n\n👉 https://wa.me/62895384314416 (0895-3843-14416) 🙏😊";
            sendWA($phone, $replyMsg, $token, $url);
            saveHistory($pdo, $phone, 'assistant', $replyMsg);
            http_response_code(200); exit('OK');
        }
    }
}

// ══════════════════════════════════════════════════════════════════════════════
// EXPENSE BOT — nomor Ayu
// ══════════════════════════════════════════════════════════════════════════════
if ($expUserId !== false && $type === 'text') {
    logIt("EXPENSE FLOW: phone=$phone userId=$expUserId");
    $answer     = trim(strtolower($text));
    $pendingDup = expGetPending($pdo, $phone, 'expense_dupcheck');

    if ($pendingDup !== null) {
        if ($answer === '1' || strpos($answer, 'ya') !== false) {
            expClearPending($pdo, $phone, 'expense_dupcheck');
            expSavePending($pdo, $phone, $pendingDup);
            sendWA($phone, "Oke kak, pengeluaran ini buat operasional kantor (bisnis) atau keperluan pribadi?
1. 💼 Bisnis
2. 🏠 Pribadi", $token, $url);
        } elseif ($answer === '2' || strpos($answer, 'batal') !== false) {
            expClearPending($pdo, $phone, 'expense_dupcheck');
            sendWA($phone, "❌ Dibatalkan.", $token, $url);
        } else {
            sendWA($phone, "Balas *1* tetap simpan atau *2* batal", $token, $url);
        }
        http_response_code(200); exit('OK');
    }

    $pendingItems = expGetPending($pdo, $phone, 'expense_items');
    if ($pendingItems !== null) {
        if ($answer === '1' || strpos($answer, 'bisnis') !== false) {
            expClearPending($pdo, $phone, 'expense_items');
            $results = expInsertBiz($pdo, $expUserId, $pendingItems, $endpoint, $apiKey, $model);
            sendWA($phone, expBuildConfirm($results, 'bisnis'), $token, $url);
            logIt("EXPENSE BISNIS inserted=".count($results));
        } elseif ($answer === '2' || strpos($answer, 'pribadi') !== false) {
            expClearPending($pdo, $phone, 'expense_items');
            $results = expInsertPersonal($pdo, $expUserId, $pendingItems, $endpoint, $apiKey, $model);
            sendWA($phone, expBuildConfirm($results, 'pribadi'), $token, $url);
            logIt("EXPENSE PRIBADI inserted=".count($results));
        } elseif ($answer === 'batal' || $answer === 'cancel') {
            expClearPending($pdo, $phone, 'expense_items');
            sendWA($phone, "❌ Dibatalkan.", $token, $url);
        } else {
            sendWA($phone, "Boleh dikonfirmasi kak, ini masuk ke Bisnis atau Pribadi? 
Balas *1* Bisnis atau *2* Pribadi ya. 
(Ketik *batal* kalau mau dicancel)", $token, $url);
        }
        http_response_code(200); exit('OK');
    }

    $items = expParseItems($text);
    if ($items) {
        $dupes = expCheckDuplicate($pdo, $expUserId, $items);
        if (!empty($dupes)) {
            expSavePending($pdo, $phone, $items, 'expense_dupcheck');
            $warn = "⚠️ *Hari ini sudah ada:*
";
            foreach ($dupes as $d) { $warn .= "• {$d['existing']['description']} — ".expFmt($d['existing']['amount'])." [{$d['existing']['category']}]
"; }
            $warn .= "
Tetap simpan lagi?
1. ✅ Ya, simpan
2. ❌ Batal";
            sendWA($phone, $warn, $token, $url);
            logIt("EXPENSE DUPCHECK: ada duplikat");
        } else {
            expSavePending($pdo, $phone, $items);
            $preview = ''; $total = 0;
            foreach ($items as $it) { $preview .= "
• {$it['desc']} — ".expFmt($it['amount']); $total += $it['amount']; }
            if (count($items)>1) $preview .= "
💰 Total: ".expFmt($total);
            sendWA($phone, "📝 *Catat pengeluaran:* " . $preview . "\n\nOke kak, ini mau dicatat buat operasional kantor (bisnis) atau keperluan pribadi?\n1. 💼 Bisnis\n2. 🏠 Pribadi", $token, $url);
            logIt("EXPENSE PENDING saved");
        }
    } else {
        sendWA($phone, "Format nyatetnya simpel kok kak, tinggal ketik: *nama_barang nominal*. 

Contoh: 
• bensin 50rb 
• makan 30.000
• parkir 5k", $token, $url);
        logIt("EXPENSE: format tidak dikenali");
    }
    http_response_code(200); exit('OK');
}
// ── END EXPENSE BOT ──────────────────────────────────────────────────────────

// Bot aktif 24 jam — jam operasional dikelola dari AI Knowledge

// ── Handle Bukti Transfer / Pembayaran / Gambar / Dokumen ──────────────────
$textLower = strtolower($text);

$isTransferQuery = (
    strpos($textLower, 'bukti transfer') !== false ||
    strpos($textLower, 'bukti tf') !== false ||
    strpos($textLower, 'bukti bayar') !== false ||
    strpos($textLower, 'bukti pembayaran') !== false ||
    strpos($textLower, 'bukti dp') !== false ||
    strpos($textLower, 'sudah transfer') !== false ||
    strpos($textLower, 'sudah tf') !== false ||
    strpos($textLower, 'sudah bayar') !== false ||
    strpos($textLower, 'sudah dibayar') !== false ||
    strpos($textLower, 'sudah bayar dp') !== false ||
    strpos($textLower, 'struk transfer') !== false ||
    strpos($textLower, 'resi transfer') !== false ||
    strpos($textLower, 'nota bayar') !== false ||
    (strpos($textLower, 'pembayaran') !== false && (strpos($textLower, 'sudah') !== false || strpos($textLower, 'ini') !== false || strpos($textLower, 'cek') !== false)) ||
    (strpos($textLower, 'transfer') !== false && (strpos($textLower, 'sudah') !== false || strpos($textLower, 'ini') !== false || strpos($textLower, 'cek') !== false))
);

$isAskingHowToTransfer = (
    strpos($textLower, 'ke mana') !== false ||
    strpos($textLower, 'kemana') !== false ||
    strpos($textLower, 'rekening') !== false ||
    strpos($textLower, 'no rek') !== false ||
    strpos($textLower, 'cara transfer') !== false ||
    strpos($textLower, 'bisa transfer') !== false ||
    strpos($textLower, 'via apa') !== false
);

// ── Penanganan Khusus Gambar (Foto / Hasil Scan Dokumen / Spek Laptop / Bukti Transfer) ──
$imageExtractedText = '';
$isDefiniteProofOfPayment = false;

if ($type === 'image') {
    $mediaUrl = extractMediaUrlFromPayload($data);
    logIt("IMAGE RECEIVED: phone=$phone mediaUrl=" . ($mediaUrl ? substr($mediaUrl, 0, 80) : '[NONE]') . " caption=" . substr($text, 0, 50));

    if (!empty($mediaUrl)) {
        // Lakukan pembacaan gambar (Scan Dokumen / Foto Spek / OCR / Vision)
        $imageExtractedText = botReadImageAndExtractText($mediaUrl, $cfg);
        if (!empty($imageExtractedText)) {
            logIt("IMAGE OCR EXTRACTED TEXT: " . substr(str_replace(["\n", "\r"], " ", $imageExtractedText), 0, 200));
        }
    }

    // Deteksi apakah gambar yang dikirim adalah BUKTI PEMBAYARAN / TRANSFER
    // Kategori eksplisit dari model vision (DeepSeek/9router/Gemini) dipakai lebih dulu.
    // Tanpa ini, kalimat prompt ("BUKTI TRANSFER") bisa ter-echo di jawaban model dan
    // gambar apa pun dikira bukti transfer (kejadian 6 Des 2026 21:32 WIB).
    $imgTextLower = strtolower($imageExtractedText);
    $visionKategori = '';
    if (preg_match('/kategori\s*[:\-]\s*(transfer|identitas|laptop|lainnya)/i', $imageExtractedText, $mk)) {
        $visionKategori = strtoupper($mk[1]);
        logIt("IMAGE KATEGORI (vision): $visionKategori");
    }
    $hasPaymentKeywords = (
        strpos($imgTextLower, 'bukti_transfer') !== false ||
        strpos($imgTextLower, 'transfer berhasil') !== false ||
        strpos($imgTextLower, 'transaksi berhasil') !== false ||
        strpos($imgTextLower, 'berhasil ditransfer') !== false ||
        strpos($imgTextLower, 'berhasil transfer') !== false ||
        strpos($imgTextLower, 'bukti transfer') !== false ||
        strpos($imgTextLower, 'struk transfer') !== false ||
        strpos($imgTextLower, 'm-bca') !== false ||
        strpos($imgTextLower, 'bca mobile') !== false ||
        strpos($imgTextLower, 'mybca') !== false ||
        strpos($imgTextLower, 'livin') !== false ||
        strpos($imgTextLower, 'brimo') !== false ||
        strpos($imgTextLower, 'bni mobile') !== false ||
        strpos($imgTextLower, 'bsi mobile') !== false ||
        strpos($imgTextLower, 'seabank') !== false ||
        strpos($imgTextLower, 'bank jago') !== false ||
        strpos($imgTextLower, 'qris') !== false ||
        strpos($imgTextLower, 'rekening tujuan') !== false ||
        strpos($imgTextLower, 'nominal transfer') !== false ||
        strpos($imgTextLower, 'total transaksi') !== false ||
        strpos($imgTextLower, 'total bayar') !== false ||
        strpos($imgTextLower, 'status berhasil') !== false ||
        strpos($imgTextLower, 'transaksi sukses') !== false ||
        strpos($imgTextLower, 'pembayaran berhasil') !== false ||
        (strpos($imgTextLower, 'transfer') !== false && (strpos($imgTextLower, 'rp') !== false || strpos($imgTextLower, 'idr') !== false)) ||
        (strpos($imgTextLower, 'pembayaran') !== false && (strpos($imgTextLower, 'rp') !== false || strpos($imgTextLower, 'idr') !== false))
    );

    // Dianggap bukti pembayaran HANYA JIKA ada indikasi kuat bukti transfer atau teks user menyatakan transfer.
    // Kalau model vision sudah menyebut kategori selain TRANSFER, keyword dari teks gambar diabaikan.
    if ($visionKategori !== '' && $visionKategori !== 'TRANSFER') {
        $hasPaymentKeywords = false;
        $isTransferQuery = false;
    }
    if ($visionKategori === 'TRANSFER' || ($isTransferQuery && !$isAskingHowToTransfer) || $hasPaymentKeywords) {
        $isDefiniteProofOfPayment = true;
    }
}

// ── Handle Jika Benar-Benar BUKTI TRANSFER / PEMBAYARAN ──────────────────
if ($isDefiniteProofOfPayment || ($type === 'document' && ($isTransferQuery || empty($text))) || (!$type && $isTransferQuery && !$isAskingHowToTransfer)) {
    logIt("PAYMENT / TRANSFER PROOF HANDLER: bukti transfer valid diterima dari $phone (type=$type)");

    $reply = "Terima kasih kak! Bukti transfer/pembayarannya sudah kami terima 🙏\n\nSedang kami teruskan ke admin keuangan untuk dicek dan diverifikasi. Mohon ditunggu sebentar ya kak, admin kami akan segera konfirmasi di sini 😊";

    sendWA($phone, $reply, $token, $url);
    saveHistory($pdo, $phone, 'user', !empty($text) && $text !== '[GAMBAR_DIKIRIM]' ? $text : ($type === 'image' ? '[Mengirim bukti transfer/foto]' : '[Mengirim dokumen/bukti transfer]'));
    saveHistory($pdo, $phone, 'assistant', $reply);

    // ── Pause bot untuk nomor ini, supaya AI tidak ikut membalas sebelum admin cek manual ──
    $nowStrPay = date('Y-m-d H:i:s');
    $pdo->prepare("INSERT INTO bot_paused_phones (phone, paused_by, status, created_at, updated_at) VALUES (?, 'payment_proof', 'paused', ?, ?) ON DUPLICATE KEY UPDATE status='paused', created_at=VALUES(created_at), updated_at=VALUES(updated_at)")
        ->execute([$phone, $nowStrPay, $nowStrPay]);

    // ── Notifikasi ke semua nomor admin beserta ringkasan teks Vision/OCR bukti transfer ──
    $jenisBukti = $type === 'image' ? 'Foto Bukti Transfer (Vision/OCR)' : ($type === 'document' ? 'Dokumen Bukti' : 'Pesan Teks Konfirmasi');
    $ocrSummary = !empty($imageExtractedText) ? "\n\n📄 *Hasil Analisis Vision/OCR:*\n" . mb_substr($imageExtractedText, 0, 800) : "";
    $adminNotif = "🔔 *BUKTI PEMBAYARAN MASUK*\n\n"
                . "👤 *Pengirim:* wa.me/{$phone}\n"
                . "📎 *Jenis:* {$jenisBukti}"
                . "{$ocrSummary}\n\n"
                . "⚠️ *Bot di-pause otomatis* untuk nomor ini agar tidak mengganggu pengecekan manual. Silakan verifikasi dana masuk di rekening/kasir, lalu balas customer. Jika sudah selesai, ketik *play bot* di chat tsb (dari nomor bisnis).";

    foreach ($ADMIN_PHONES as $adminPhone) {
        sendWA($adminPhone, $adminNotif, $token, $url);
    }

    logIt("PAYMENT / TRANSFER PROOF HANDLER: replied to $phone, paused, notified admin");
    http_response_code(200); exit('OK');
}

// ── Handle jika Gambar BUKAN bukti pembayaran (Hasil Scan Dokumen / KTP / Spesifikasi Laptop / Foto Kerusakan) ──
if ($type === 'image') {
    logIt("IMAGE CONTENT PROCESSED (Not payment proof): phone=$phone");
    $userCaption = ($text !== '[GAMBAR_DIKIRIM]') ? $text : '';

    if (!empty($imageExtractedText)) {
        $formattedText = "[PENGGUNA MENGIRIMKAN GAMBAR HASIL FOTO/SCAN]\n";
        $formattedText .= "Teks / informasi yang terbaca dari gambar:\n\"\"\"\n" . $imageExtractedText . "\n\"\"\"\n";
        if (!empty($userCaption)) {
            $formattedText .= "\nPertanyaan / Pesan dari pengguna: \"" . $userCaption . "\"";
        } else {
            $formattedText .= "\n(Pengguna mengirim foto/scan ini tanpa caption. Analisis dan bantu jawab kebutuhan pengguna mengenai isi gambar/dokumen/spesifikasi tersebut secara ramah dan profesional).";
        }
        $text = $formattedText;
    } else {
        if (!empty($userCaption)) {
            $text = "[PENGGUNA MENGIRIMKAN GAMBAR FOTO/SCAN dengan keterangan: \"{$userCaption}\"].";
        } else {
            $text = "[PENGGUNA MENGIRIMKAN GAMBAR FOTO/SCAN].";
        }
    }
}

// ── Handle pesan suara / voice note / audio ────────────────────────────────
if ($type === 'audio' || $type === 'voice' || $type === 'ptt') {
    logIt("AUDIO HANDLER: pesan suara diterima dari $phone");

    $reply = "Maaf kak, voice notenya belum bisa kami dengar. Ketik aja ya 🙏";

    sendWA($phone, $reply, $token, $url);
    saveHistory($pdo, $phone, 'user', '[Mengirim pesan suara]');
    saveHistory($pdo, $phone, 'assistant', $reply);

    logIt("AUDIO HANDLER: replied to $phone");
    http_response_code(200); exit('OK');
}

// ── GERBANG NEGO / PENAWARAN HARGA (SOP tegas: harga pas/nett, tidak bisa dinego) ──
// Owner 24 Okt 2026: SOP sudah jelas tidak bisa nego apapun. Ketika pelanggan
// menawar harga sewa/ongkir (mis. "Ga bs ka 100rb yg i3 udah anter jmpt?"),
// bot WAJIB tegas menjawab tidak bisa dan tidak boleh dialihkan ke admin pengantaran.
if (!$isAdmin && !$isGroupDilayani && !$isLocation && BotHandoffAntrean::isNego((string) $text)) {
    $replyNego = BotHandoffAntrean::balasanTolakNego();
    sendWA($phone, $replyNego, $token, $url);
    saveHistory($pdo, $phone, 'assistant', $replyNego);
    logIt("NEGO HANDLER: tolak penawaran harga dari $phone: \"$text\"");
    http_response_code(200); exit('OK');
}

// ── GERBANG DINI PENGANTARAN ADDRESS-BLOCK (celah ditutup 15 Okt 2026) ──────
// Kenapa DIPASANG DI SINI: blok alamat/geocode di bawah ini menangkap lebih
// dulu setiap pesan yang memuat alamat lengkap, lalu menjawab "Kami deteksi
// lokasi kakak di sekitar…". Akibatnya pesan GABUNGAN alamat lengkap + niat
// jadwal (contoh nyata: "kapan antar ke alamat saya? alamat saya di Jl Melati
// Raya No. 10") dijawab jalur ongkir lama, dan baru dialihkan ke admin pada
// pesan BERIKUTNYA — padahal Owner memutuskan pengantaran WAJIB ke admin.
//
// Sengaja SEMPIT: hanya NIAT JADWAL (BotHandoffAntrean::alasanJadwalPengantaran()).
//   • Pesan ALAMAT MURNI tanpa niat jadwal ("alamat saya di Jl Melati Raya No.
//     10, Bekasi") TIDAK disentuh — tetap jalur ongkir/geocode lama.
//   • Niat "ambil/jemput setelah sewa selesai" juga dikecualikan, supaya blok
//     retrieval lama (di bawah) tetap jadi penangan pesan seperti itu.
//
// Gerbang AKHIR (tepat sebelum AI) tetap ada untuk sisa pesan pengantaran;
// keduanya memakai fungsi yang sama supaya kata-kata & antreannya tidak beda.
if (!$isAdmin && !$isGroupDilayani && !$isLocation && empty($GLOBALS['_bot_wa_paksa_jawab'])) {
    $sebabJadwalDini = BotHandoffAntrean::alasanJadwalPengantaran((string) $text);

    if ($sebabJadwalDini !== null) {
        alihkanPengantaranKeAdmin(
            $pdo,
            $phone,
            (string) $text,
            $sebabJadwalDini,
            $data['pushName'] ?? null,
            $token,
            $url,
            'dini'
        );
    }
}

// -- Handle KONFIRMASI alamat teks yang baru di-geocode --
$pendingAddrConfirm = expGetPending($pdo, $phone, 'address_confirm');
$addrConfirmDilepas = false;

// Gerbang ini tidak boleh menyandera percakapan. Kalau sudah lewat 20 menit,
// lepaskan supaya pesan berikutnya diproses seperti biasa.
if ($pendingAddrConfirm !== null && !$isLocation
    && (time() - (int) ($pendingAddrConfirm['ts'] ?? time())) > 1200) {
    expClearPending($pdo, $phone, 'address_confirm');
    logIt("ADDR CONFIRM: kedaluwarsa - gerbang dilepas, pesan diproses normal");
    $pendingAddrConfirm = null;
}

if ($pendingAddrConfirm !== null && !$isLocation) {
    $jawaban = strtolower(trim($text));
    // Pencocokan harus KATA UTUH. Versi lama memakai strpos sehingga "ya"
    // cocok dengan akhiran kata lain — "harganYA", "saya", "yang" — dan pesan
    // seperti "berapa harganya" diam-diam dianggap menjawab "Ya".
    $isYa    = (bool) preg_match('/\b(?:ya|iya|iyaa|yes|benar|bener|betul|sesuai|sudah|udah|oke|ok|okay|siap|sip|mantap)\b/u', $jawaban);
    $isTidak = (bool) preg_match('/\b(?:tidak|tdk|bukan|salah|nggak|gak|ga|ngga|engga|belum|no)\b/u', $jawaban);
    // TIDAK harus dicek lebih dulu: "tidak sesuai" mengandung kata "sesuai".
    if ($isTidak) { $isYa = false; }

    if ($isYa) {
        expClearPending($pdo, $phone, 'address_confirm');
        $jarak = (float) $pendingAddrConfirm['jarak'];
        $maps  = $pendingAddrConfirm['maps'] ?? '';
        $jarakTeks = jarakTampilTeks($jarak);   // tampilan pelanggan: bulat ke bawah

        // Sama seperti jalur share-location: kalau pelanggan SUDAH pernah
        // menjawab Pribadi/Perusahaan (tersimpan di bot_wa_pending `sewa_type`),
        // jangan tanya lagi — jawab langsung.
        $sewaTypeTersimpan = expGetPending($pdo, $phone, 'sewa_type');
        $sewaTypeTersimpan = is_string($sewaTypeTersimpan) ? strtolower(trim($sewaTypeTersimpan)) : '';

        if (in_array($sewaTypeTersimpan, ['pribadi', 'perusahaan'], true)) {
            $replyMsg = responJarakJenisSewa($pdo, $phone, $jarak, $sewaTypeTersimpan);
            logIt("ADDR CONFIRM ya: jarak=$jarak km — sewa_type '$sewaTypeTersimpan' sudah tersimpan, tidak tanya ulang");
        } else {
            // Ambang jarak, ongkir, dan kalimat "belum bisa kami layani" dipusatkan
            // di responJarakJenisBelumDiketahui() supaya jalur konfirmasi alamat dan
            // jalur share-location memakai aturan yang sama persis.
            $responJarak = responJarakJenisBelumDiketahui($pdo, $jarak);
            if (!empty($responJarak['tanya_jenis'])) {
                try {
                    expSavePending($pdo, $phone, ['jarak' => $jarak, 'maps' => $maps], 'location_type');
                } catch (\Throwable $__e) {
                    logIt("WARN simpan pending location_type gagal (DB?): " . $__e->getMessage());
                }
            }
            $replyMsg = $responJarak['reply'];
            logIt("ADDR CONFIRM ya: jarak=$jarak km - balasan jarak/jenis sewa (tanya_jenis=" . (!empty($responJarak['tanya_jenis']) ? '1' : '0') . ")");
        }
    } elseif ($isTidak) {
        expClearPending($pdo, $phone, 'address_confirm');
        $replyMsg = "Baik kak, mohon maaf alamatnya kurang pas \xf0\x9f\x99\x8f Boleh coba share lokasi langsung lewat fitur share location WhatsApp ya kak? Biar kami bisa cek jaraknya lebih akurat \xf0\x9f\x93\x8d";
        logIt("ADDR CONFIRM tidak - minta share location");
    } else {
        $replyMsg = "Maaf kak, kami belum mengerti jawabannya \xf0\x9f\x98\x85 Apakah alamat yang terdeteksi tadi sudah benar? (Ya / Tidak)";
        logIt("ADDR CONFIRM: jawaban tidak dikenali, tanya ulang");
        // Dulu di sini bot menahan pelanggan: SEMUA pesan lain ikut dijawab
        // "Ya / Tidak". Sekarang gerbangnya dilepas dan pesan ini diproses biasa.
        expClearPending($pdo, $phone, 'address_confirm');
        $addrConfirmDilepas = true;
        logIt("ADDR CONFIRM: gerbang dilepas, pesan diproses normal");
    }

    if (!$addrConfirmDilepas) {
        sendWA($phone, $replyMsg, $token, $url);
        saveHistory($pdo, $phone, 'assistant', $replyMsg);
        http_response_code(200); exit('OK');
    }
}

// -- Handle alamat TEKS baru -- geocode, lalu minta konfirmasi --
// Dua jalur:
//   a) pelanggan menulis alamat  -> geocode TEKS YANG SUDAH DIBERSIHKAN (bukan badan pesan mentah)
//   b) pelanggan menempel teks konfirmasi pesanan / pesan berkode INV -> itu KONFIRMASI,
//      bukan alamat. Alamatnya diambil dari DATA PESANAN (ci_rentals) lalu di-geocode.
if ($isAddressText || $isKonfirmasiPesanan) {
    $teksGeo     = $isAddressText ? (string) ($GLOBALS['_teks_alamat_bersih'] ?? $text) : '';
    $sumberAlamat = $isAddressText ? 'teks pelanggan (setelah dibersihkan)' : '';

    $geo = $teksGeo !== '' ? geocodeAddress($teksGeo) : null;
    if ($teksGeo !== '') {
        logIt("ADDR TEXT geocode sumber=teks pelanggan: '$teksGeo' -> " . ($geo ? "lat={$geo['lat']} lng={$geo['lng']}" : 'GAGAL'));
    }

    // Alamat dari data pesanan dipakai bila teks pelanggan bukan alamat (tempelan
    // konfirmasi pesanan) atau geocoding teks gagal. Data pesanan adalah sumber
    // yang benar: kolom domisili ci_rentals (form pendaftaran) — bukan badan chat.
    if (!$geo) {
        $invPesan = '';
        if (preg_match('/(INV[A-Z0-9]{6,})/i', (string) $text, $mInv)) {
            $invPesan = strtoupper($mInv[1]);
        }
        $pesanan = alamatDariPesanan($pdo, $invPesan, $phone);
        if (($pesanan['teks'] ?? '') !== '') {
            $geo = geocodeAddress($pesanan['teks']);
            $sumberAlamat = 'data pesanan ' . ($pesanan['sumber'] ?? '');
            logIt("ADDR PESANAN: alamat dari " . ($pesanan['sumber'] ?? '-') . " = '" . $pesanan['teks'] . "' -> "
                  . ($geo ? "lat={$geo['lat']} lng={$geo['lng']}" : 'GAGAL di-geocode'));
        } else {
            logIt("ADDR PESANAN: tidak ada alamat tersimpan untuk phone=$phone inv='$invPesan'");
        }
    }

    if ($geo) {
        $jarak = jarakJalanKeToko($geo['lat'], $geo['lng']);
        // Teks yang DILIHAT pelanggan dibulatkan ke bawah (20,6 km -> "20 km");
        // angka presisi 1 desimal tetap ditulis ke log di bawah.
        $jarakTeks = jarakTampilTeks($jarak);
        $mapsUrl = "https://www.google.com/maps?q={$geo['lat']},{$geo['lng']}";

        expSavePending($pdo, $phone, [
            'jarak'   => $jarak,
            'maps'    => $mapsUrl,
            'ts'      => time(),
            'akurasi' => $geo['akurasi'] ?? 'alamat',
            'sumber'  => $sumberAlamat,
        ], 'address_confirm');

        $replyMsg = "Kami deteksi lokasi kakak di sekitar:\n\xf0\x9f\x93\x8d {$geo['display_name']}\n\nJaraknya kira-kira {$jarakTeks} dari toko kami. Ini sudah sesuai kak? (Ya / Tidak)\n\nKalau mau lebih akurat, kakak bisa share lokasi langsung lewat WhatsApp ya \xf0\x9f\x99\x8f";
        logIt("ADDR CONFIRM dikirim: sumber=$sumberAlamat jarak=" . number_format($jarak, 1, '.', '') . " km (presisi) / tampil='{$jarakTeks}' (" . metodeJarakTeks() . ")");

        // Hasil dari kandidat tingkat wilayah (mis. hanya "tangerang, banten")
        // bisa meleset, jadi diberi tahu supaya pelanggan tidak salah sangka.
        if (($geo['akurasi'] ?? 'alamat') !== 'alamat') {
            $replyMsg .= "\n\n_Catatan: ini masih perkiraan dari nama wilayah, jadi bisa meleset sedikit ya kak._";
            logIt("ADDR TEXT: hasil perkiraan (wilayah), catatan ditambahkan");
        }

        sendWA($phone, $replyMsg, $token, $url);
        saveHistory($pdo, $phone, 'assistant', $replyMsg);
        http_response_code(200); exit('OK');
    } else {
        logIt("ADDR TEXT/PESANAN: geocoding gagal (teks pelanggan maupun data pesanan), lanjut ke AI normal");
    }
}

// ── Handle lokasi — tanya dulu pribadi/perusahaan, lalu putuskan radius ───────
$pendingLoc = expGetPending($pdo, $phone, 'location_type');

// Kasus A: ada pending lokasi tersimpan, dan user baru balas pribadi/perusahaan
if ($pendingLoc !== null && isset($pendingLoc['jarak']) && !$isLocation) {
    $jarakTersimpan  = (float)$pendingLoc['jarak'];
    $jarakTeks       = jarakTampilTeks($jarakTersimpan);   // tampilan pelanggan: bulat ke bawah
    $mapsUrl         = $pendingLoc['maps'] ?? '';
    $jawaban         = strtolower(trim($text));

    $isPribadi     = strpos($jawaban, 'pribadi') !== false || strpos($jawaban, '1') !== false || strpos($jawaban, 'personal') !== false;
    $isPerusahaan  = strpos($jawaban, 'perusahaan') !== false || strpos($jawaban, '2') !== false || strpos($jawaban, 'kantor') !== false || strpos($jawaban, 'bisnis') !== false || strpos($jawaban, 'company') !== false;

    // Niat membatalkan/menunda diperiksa LEBIH DULU: di gerbang ini kata "cancel"
    // sebelumnya dijawab pertanyaan yang sama, lalu setelah pelanggan menulis
    // "pribadi" bot justru melanjutkan penawaran ongkir — pelanggan menghilang
    // (kasus nyata 12 Okt 2026 11:45 WIB, nomor 6282122643775: "kak cancel dl ya").
    if (preg_match('/\b(?:cancel|batal|batalkan|gak jadi|ga jadi|nggak jadi|tidak jadi|tdk jadi|nanti dulu|nanti aja|nanti saja|jangan dulu|gausah|ga usah|gak usah|nggak usah|tidak usah)\b/u', $jawaban)) {
        expClearPending($pdo, $phone, 'location_type');
        expClearPending($pdo, $phone, 'location_type_gate_try');
        $replyMsg = "Baik kak, tidak masalah 🙏 Nanti kalau butuh sewa laptop lagi tinggal chat kami ya.";
        logIt("LOC HANDLER: niat batal/menunda — pending lokasi dibersihkan, berhenti menawarkan (phone=$phone)");
    } elseif ($isPribadi) {
        expClearPending($pdo, $phone, 'location_type');
        // Balasan + ongkir dipusatkan di responJarakJenisSewa() supaya jalur
        // share-location/konfirmasi alamat memakai aturan yang sama.
        $replyMsg = responJarakJenisSewa($pdo, $phone, $jarakTersimpan, 'pribadi');
    } elseif ($isPerusahaan) {
        expClearPending($pdo, $phone, 'location_type');
        $replyMsg = responJarakJenisSewa($pdo, $phone, $jarakTersimpan, 'perusahaan');
    } else {
        // Jawaban tidak dikenali — gerbang ini tidak boleh menyandera percakapan:
        // dilepas pada jawaban tak dikenal ke-2, memakai pola pelepas yang sudah
        // dipakai gerbang sewa (sewa_type_gate_try).
        $percobaanLoc = expGetPending($pdo, $phone, 'location_type_gate_try');
        $percobaanLoc = is_scalar($percobaanLoc) ? (int) $percobaanLoc : 0;
        if ($percobaanLoc >= 1) {
            expClearPending($pdo, $phone, 'location_type');
            expClearPending($pdo, $phone, 'location_type_gate_try');
            $replyMsg = "Baik kak, tidak masalah 🙏 Kalau nanti sudah jelas mau sewa untuk *Pribadi* atau *Perusahaan*, tinggal chat kami lagi ya.";
            logIt("LOC HANDLER: gerbang dilepas setelah jawaban tak dikenal ke-2 (phone=$phone)");
        } else {
            expSavePending($pdo, $phone, '1', 'location_type_gate_try');
            $replyMsg = "Maaf kak, kami belum mengerti jawabannya 😅\n\nRencananya sewa untuk:\n1. 🏠 *Pribadi*\n2. 🏢 *Perusahaan / Kantor*";
            logIt("LOC HANDLER: jawaban tidak dikenali, tanya ulang (percobaan 1)");
        }
    }

    sendWA($phone, $replyMsg, $token, $url);
    saveHistory($pdo, $phone, 'assistant', $replyMsg);
    http_response_code(200); exit('OK');
}

// Kasus B: user baru kirim lokasi.
//
// Jenis sewa (Pribadi/Perusahaan) HANYA ditanyakan kalau pelanggan memang belum
// pernah menjawabnya. Jawabannya tersimpan di bot_wa_pending key `sewa_type`
// (diisi gerbang sewa di atas, sekitar baris 1200). Dulu blok ini selalu
// bertanya ulang sehingga pelanggan yang sudah menjawab "Pribadi" ditanya lagi
// — bukti 14 Okt 2026 phone 628118981778: `sewa_type` = "pribadi" sudah
// tersimpan sejak 13 Okt 07:20:43, tetapi 14 Okt 03:51 bot tetap mengirim
// pertanyaan "rencananya sewa untuk: 1. Pribadi 2. Perusahaan/Kantor".
if ($isLocation) {
    $locRaw  = $GLOBALS['_locRaw'] ?? null;

    // Koordinat tidak terbaca -> JANGAN menghitung jarak. Dulu baris ini memakai
    // `: 0` sehingga pelanggan diberi tahu "0 km" untuk lokasi yang jauh
    // (bukti 15 Okt 12:13:57 nomor 628136548995: tautan peta maps.app.goo.gl
    // diganti penanda lalu dijawab 0 km, padahal lokasinya ~19,6 km).
    if (!$locRaw) {
        $replyMsg = "Mohon maaf kak, titik lokasinya belum bisa kami baca 🙏\n\n"
                  . "Boleh dikirim ulang lewat *share location* (📍 lampiran → Lokasi) atau tuliskan alamat lengkapnya "
                  . "(nama jalan, nomor, RT/RW, kelurahan, kecamatan) ya kak.\n\n"
                  . "Kalau tadi kakak mengirim *tautan peta*, tautan itu sering tidak memuat titik koordinat sehingga belum bisa kami pakai.";
        logIt("LOC: koordinat tidak terbaca -> minta share location/alamat (jarak TIDAK dipatok 0 km)");
        sendWA($phone, $replyMsg, $token, $url);
        saveHistory($pdo, $phone, 'assistant', $replyMsg);
        http_response_code(200); exit('OK');
    }

    // Jarak TEMPUH (rute berkendara OSRM), bukan garis lurus — lihat jarakJalanKeToko().
    $jarak   = jarakJalanKeToko($locRaw['lat'], $locRaw['lng']);
    // Tampilan pelanggan dibulatkan ke bawah; presisi 1 desimal tetap ada di log "LOC:".
    $jarakTeks = jarakTampilTeks($jarak);
    $mapsUrl = "https://www.google.com/maps?q={$locRaw['lat']},{$locRaw['lng']}";

    $sewaTypeTersimpan = expGetPending($pdo, $phone, 'sewa_type');
    $sewaTypeTersimpan = is_string($sewaTypeTersimpan) ? strtolower(trim($sewaTypeTersimpan)) : '';

    if (in_array($sewaTypeTersimpan, ['pribadi', 'perusahaan'], true)) {
        // Sudah dijawab pelanggan -> langsung balas jarak + ongkir, tanpa bertanya lagi.
        $replyMsg = responJarakJenisSewa($pdo, $phone, $jarak, $sewaTypeTersimpan);
        logIt("LOC: jarak=$jarak km — sewa_type '$sewaTypeTersimpan' sudah tersimpan, tidak tanya ulang");
    } else {
        // Jenis sewa belum dijawab: ambang jarak, ongkir, dan kalimat "belum bisa kami
        // layani" semuanya dari responJarakJenisBelumDiketahui() (satu sumber kalimat).
        $responJarak = responJarakJenisBelumDiketahui($pdo, $jarak);
        if (!empty($responJarak['tanya_jenis'])) {
            try {
                expSavePending($pdo, $phone, ['jarak' => $jarak, 'maps' => $mapsUrl], 'location_type');
            } catch (\Throwable $__e) {
                logIt("WARN simpan pending location_type gagal (DB?): " . $__e->getMessage());
            }
        }
        $replyMsg = $responJarak['reply'];
        logIt("LOC: jarak=$jarak km — balasan jarak/jenis sewa (tanya_jenis=" . (!empty($responJarak['tanya_jenis']) ? '1' : '0') . ")");
    }

    sendWA($phone, $replyMsg, $token, $url);
    saveHistory($pdo, $phone, 'assistant', $replyMsg);
    http_response_code(200); exit('OK');
}

// ── Handle "Pesan via katalog" (Dahulukan agar tidak kena isLaptopQuery) ─
if (stripos($text, 'Pesan via katalog') !== false) {
    logIt("CATALOG MESSAGE detected from user");

    // Cek apakah sudah ada history — kalau sudah, abaikan (jangan spam catalog response)
    $existingHistory = [];
    $redis = connectRedis();
    if ($redis) {
        try {
            $historyCount = $redis->llen("history:" . $phone);
        } catch (Exception $e) {
            $historyCount = 0;
        }
    } else {
        try {
            $stmtH = $pdo->prepare("SELECT COUNT(*) FROM bot_wa_history WHERE phone = ?");
            $stmtH->execute([$phone]);
            $historyCount = (int)$stmtH->fetchColumn();
        } catch (Exception $e) { $historyCount = 0; }
    }

    if ($historyCount > 0) {
        // Sudah ada history — skip catalog response, biarkan AI handle
        logIt("CATALOG SKIP: history sudah ada ($historyCount msgs), lanjut ke AI");
    } else {
        $msg = BalasanManusia::pilih(['Halo kak!', 'Hai kak!']) . ' mau tanya-tanya dulu atau langsung booking?';

        sendWA($phone, $msg, $token, $url);
        saveHistory($pdo, $phone, 'user', $text);
        saveHistory($pdo, $phone, 'assistant', $msg);

        logIt("CATALOG SELECTION RESPONDED");
        http_response_code(200); exit('OK');
    }
}

// ── Handle customer minta admin / invoice ─────────────────────────────────
$adminTriggerWords = ['admin', 'hubungi admin', 'minta admin', 'cs', 'customer service', 'operator', 'mau ngomong admin', 'sambungkan admin'];
// Permintaan ADMIN MANUSIA / LIVE AGENT (arahan Owner 27 Nov 2026): pelanggan yang
// minta dihubungkan ke orang asli tidak boleh ditahan gerbang aplikasi/katalog.
// Batas 30 karakter + daftar kata lama membuat "bisa hubungkan dengan life agent??"
// (33 karakter) lolos dan malah dijawab daftar aplikasi.
$permintaanAdminManusia = !empty($GLOBALS['_bot_wa_minta_admin']) || (bool) preg_match(
    '/\b(live\s*agent|life\s*agent|agent|agen|manusia|orang\s*asli|cs\s*(asli|manusia|beneran|real)|admin\s*(asli|manusia|beneran)|bukan\s*bot|jangan\s*bot)\b/i',
    trim((string) $text)
) || (bool) preg_match(
    '/\b(hubungkan|sambungkan|alihkan|teruskan|ngobrol|chat)\b.{0,25}\b(admin|agent|agen|manusia|cs)\b/i',
    trim((string) $text)
);
$isAdminRequest = false;
foreach ($adminTriggerWords as $kw) {
    if (stripos(trim($text), $kw) !== false && strlen(trim($text)) < 30) {
        $isAdminRequest = true; break;
    }
}
if (!$isAdminRequest && $permintaanAdminManusia) {
    $isAdminRequest = true;
    logIt("ADMIN REQUEST: pola admin manusia/live agent");
}

// Deteksi jika minta invoice/tagihan/nota/kwitansi
if (!$isAdminRequest) {
    $invoiceTriggerWords = [
        'minta invoice', 'kirim invoice', 'minta inv', 'kirim inv',
        'minta tagihan', 'kirim tagihan', 'minta nota', 'kirim nota',
        'minta kwitansi', 'kirim kwitansi', 'minta kuitansi', 'kirim kuitansi',
        'butuh invoice', 'butuh tagihan', 'butuh nota', 'butuh kwitansi', 'butuh kuitansi',
        'bagi invoice', 'bagi tagihan', 'bagi nota', 'minta bill', 'kirim bill'
    ];
    foreach ($invoiceTriggerWords as $kw) {
        if (stripos($text, $kw) !== false) {
            $isAdminRequest = 'invoice';
            break;
        }
    }

    // Cek juga kata-kata tunggal untuk invoice jika pesannya sangat pendek
    if (!$isAdminRequest && strlen(trim($text)) < 25) {
        $shortInvoiceKeywords = ['invoice', 'tagihan', 'nota', 'kwitansi', 'kuitansi', 'bill'];
        foreach ($shortInvoiceKeywords as $kw) {
            if (stripos(trim($text), $kw) !== false) {
                $isAdminRequest = 'invoice';
                break;
            }
        }
    }
}

// Auto-detect stuck: cek apakah 3 pesan terakhir dari user dalam 10 menit terakhir sama/mirip
if (!$isAdminRequest) {
    $recentMsgs = [];
    $redis = connectRedis();
    if ($redis) {
        try {
            $key = "history:" . $phone;
            $list = $redis->lrange($key, 0, -1);
            $tenMinsAgo = time() - 600;
            for ($i = count($list) - 1; $i >= 0; $i--) {
                $decoded = json_decode($list[$i], true);
                if ($decoded && $decoded['role'] === 'user') {
                    if (isset($decoded['timestamp']) && $decoded['timestamp'] >= $tenMinsAgo) {
                        $recentMsgs[] = $decoded['content'];
                        if (count($recentMsgs) >= 3) {
                            break;
                        }
                    }
                }
            }
        } catch (Exception $e) {
            logIt("WARN auto-detect stuck error on Redis: " . $e->getMessage());
            $recentMsgs = [];
        }
    }
    
    if (empty($recentMsgs)) {
        try {
            $stmtRecent = $pdo->prepare("
                SELECT content FROM bot_wa_history 
                WHERE phone = ? AND role = 'user' 
                  AND created_at >= DATE_SUB(NOW(), INTERVAL 10 MINUTE)
                ORDER BY id DESC LIMIT 3
            ");
            $stmtRecent->execute([$phone]);
            $recentMsgs = $stmtRecent->fetchAll(PDO::FETCH_COLUMN);
        } catch (Exception $e) {
            logIt("WARN auto-detect stuck error on MySQL: " . $e->getMessage());
        }
    }

    if (count($recentMsgs) >= 3) {
        similar_text(strtolower($recentMsgs[0]), strtolower($recentMsgs[1]), $pct1);
        similar_text(strtolower($recentMsgs[1]), strtolower($recentMsgs[2]), $pct2);
        if ($pct1 > 75 && $pct2 > 75) {
            $isAdminRequest = 'auto';
        }
    }
}

if ($isAdminRequest && !$isGroupDilayani && empty($GLOBALS['_bot_wa_paksa_jawab'])) {
    // Pause bot untuk nomor ini selama 1 jam
    $nowStr = date('Y-m-d H:i:s');
    $pdo->prepare("INSERT INTO bot_paused_phones (phone, paused_by, status, created_at, updated_at) VALUES (?, 'customer', 'paused', ?, ?) ON DUPLICATE KEY UPDATE status='paused', created_at=VALUES(created_at), updated_at=VALUES(updated_at)")
        ->execute([$phone, $nowStr, $nowStr]);

    // Balas customer
    $replyMsg = $isAdminRequest === 'auto'
        ? "Tunggu sebentar ya kak, kami sambungkan ke admin 🙏"
        : "Oke kak, sebentar ya kami sambungkan ke admin 🙏";

    sendWA($phone, $replyMsg, $token, $url);
    saveHistory($pdo, $phone, 'user',      $text);
    saveHistory($pdo, $phone, 'assistant', $replyMsg);

    // Sekaligus dicatat di antrean APLIKASI staff (menu Rent Plan), supaya
    // kalimat "kami sambungkan ke admin" benar-benar punya tindak lanjut yang
    // bisa dilihat staff — bukan janji kosong (kejadian 15 Okt 2026:
    // pelanggan 6289654561849 menunggu ditelepon, tak ada admin yang tahu).
    try {
        BotHandoffAntrean::catat($pdo, $phone, $text, BotHandoffAntrean::JENIS_MINTA_ADMIN, $data['pushName'] ?? null);
    } catch (\Throwable $e) {
        logIt("ANTREAN MINTA ADMIN: gagal mencatat: " . $e->getMessage());
    }

    logIt("ADMIN REQUEST: $phone di-pause 1 jam");
    http_response_code(200); exit('OK');
}

// ── Handle permintaan install aplikasi ─────────────────────────────────────
// Cek dulu apakah sedang menunggu jawaban nama app dari pesan sebelumnya
$pendingInstall = expGetPending($pdo, $phone, 'install_app');
// Gambar (mis. screenshot spek laptop) atau pertanyaan teknis BUKAN jawaban nama
// aplikasi. Dulu penjaga ini menelan pesan apa pun sehingga bot menjawab
// "aplikasi apa yang mau diinstall" padahal pelanggan mengirim foto spesifikasi.
$bukanJawabanApp = ($type === 'image'
    || $type === 'document'
    || preg_match('/\b(spek|spesifikasi|spec|ram|ssd|prosesor|processor|cpu|gpu|vga|layar|windows)\b/i', (string) $text));
if ($pendingInstall !== null && isset($pendingInstall['waiting']) && $bukanJawabanApp) {
    expClearPending($pdo, $phone, 'install_app');
    logIt("INSTALL pending: dilewati (pesan gambar/spesifikasi, bukan nama aplikasi)");
}
if ($pendingInstall !== null && isset($pendingInstall['waiting']) && !$bukanJawabanApp) {
    $detectedApp     = detectAllowedApp($text, daftarAplikasiDiizinkan());
    $aplikasiMandiri = detectDisallowedApp($text); // aplikasi pihak ketiga (AutoCAD, Blender, ...)

    $replyMsg = null;
    if ($detectedApp) {
        $replyMsg = "Siap kak! *{$detectedApp['label']}* bisa kami install di laptop sewaan kakak 😊\n\nNanti saat laptop sudah tiba, konfirmasi ke kami dan kami akan bantu proses instalasinya ya kak 🙏";
        expClearPending($pdo, $phone, 'install_app');
        logIt("INSTALL pending: allowed app={$detectedApp['key']}");
    } elseif ($aplikasiMandiri) {
        $replyMsg = "Boleh kak, *{$aplikasiMandiri}* silakan kakak install sendiri setelah unit diterima 😊 Asal lisensinya resmi/asli milik kakak ya (bukan crack), sistem tidak diubah, dan di-uninstall lagi sebelum unit dikembalikan 🙏\n\nKalau mau kami bantu pasang saat serah terima, yang bisa kami siapkan: *Microsoft Office*, *browser* (Chrome/Firefox/Edge), dan *Zoom Meeting*.";
        expClearPending($pdo, $phone, 'install_app');
        logIt("INSTALL pending: aplikasi mandiri=$aplikasiMandiri");
    } else {
        // Pesan susulan bukan nama aplikasi (mis. "bisa hubungkan ke live agent?").
        // Dulu dijawab "belum kenal nama aplikasinya" + daftar Office — pelanggan
        // yang minta admin manusia malah dilayani bot. Sekarang: bersihkan pending,
        // lalu teruskan ke alur normal (gerbang admin / AI).
        expClearPending($pdo, $phone, 'install_app');
        logIt("INSTALL pending: bukan nama app -> lanjut alur normal");
    }

    if ($replyMsg !== null) {
        sendWA($phone, $replyMsg, $token, $url);
        saveHistory($pdo, $phone, 'assistant', $replyMsg);
        http_response_code(200); exit('OK');
    }
}

// Deteksi permintaan install baru
if (isInstallQuery($text) && !$isLocation && $type !== 'image' && $type !== 'document') {
    $detectedApp   = detectAllowedApp($text, daftarAplikasiDiizinkan());
    $disallowedApp = detectDisallowedApp($text);

    if ($detectedApp) {
        // App langsung disebutkan dan diizinkan
        $replyMsg = "Siap kak! *{$detectedApp['label']}* bisa kami install di laptop sewaan kakak 😊\n\nNanti saat laptop sudah ada, konfirmasi ke kami ya dan kami bantu installasinya 🙏";
        expClearPending($pdo, $phone, 'install_app');
        logIt("INSTALL: allowed app={$detectedApp['key']}");
    } elseif ($disallowedApp) {
        // Aplikasi pihak ketiga (AutoCAD/Blender/Photoshop/...): boleh, asal legal & instal mandiri
        $replyMsg = "Boleh kak, *{$disallowedApp}* silakan kakak install sendiri setelah unit diterima 😊 Asal lisensinya resmi/asli milik kakak ya (bukan crack), sistem tidak diubah, dan di-uninstall lagi sebelum unit dikembalikan 🙏\n\nKalau mau kami bantu pasang saat serah terima, yang bisa kami siapkan: *Microsoft Office*, *browser* (Chrome/Firefox/Edge), dan *Zoom Meeting*.";
        expClearPending($pdo, $phone, 'install_app');
        logIt("INSTALL: aplikasi mandiri=$disallowedApp");
    } else {
        // App belum disebutkan — tanya dulu
        $replyMsg = "Boleh kak, install sendiri aplikasi apa saja diperbolehkan setelah unit diterima 😊 (AutoCAD, Blender, Photoshop dll silakan — asal lisensinya resmi, bukan crack, dan di-uninstall sebelum unit kembali.)\n\nKalau mau kami bantu pasang saat serah terima, yang tersedia: *Microsoft Office*, *browser* (Chrome/Firefox/Edge), dan *Zoom Meeting*. Kakak butuh yang mana?";
        expSavePending($pdo, $phone, ['waiting' => true], 'install_app');
        logIt("INSTALL: asking for app name");
    }
    sendWA($phone, $replyMsg, $token, $url);
    saveHistory($pdo, $phone, 'assistant', $replyMsg);
    http_response_code(200); exit('OK');
}

// ── Handle jika sewa selesai & minta diambil/dijemput ───────────────────────
$retrievalKeywords = ['ambil', 'jemput', 'kembalikan', 'kembali', 'selesai'];
$isRetrievalQuery = false;
$textLower = strtolower($text);

// "antar jemput" adalah LAYANAN PENGIRIMAN untuk order baru — bukan permintaan
// penjemputan unit yang sedang disewa. Tanpa pengecualian ini, calon pembeli yang
// bertanya "bisa antar jemput?" langsung dibalas "oke, kami info ke kurir dulu"
// padahal belum ada order (Owner, 6 Nov 2026).
$bukanAntarJemput = (strpos($textLower, 'antar jemput') === false
    && strpos($textLower, 'antar-jemput') === false
    && strpos($textLower, 'antar dan jemput') === false);

if ($bukanAntarJemput && (
    (strpos($textLower, 'ambil') !== false && (strpos($textLower, 'laptop') !== false || strpos($textLower, 'unit') !== false || strpos($textLower, 'sewa') !== false)) ||
    (strpos($textLower, 'jemput') !== false && (strpos($textLower, 'laptop') !== false || strpos($textLower, 'unit') !== false || strpos($textLower, 'sewa') !== false)) ||
    strpos($textLower, 'selesai sewa') !== false ||
    strpos($textLower, 'selesai rental') !== false ||
    strpos($textLower, 'pengembalian laptop') !== false ||
    strpos($textLower, 'mengembalikan laptop') !== false ||
    strpos($textLower, 'kembalikan laptop') !== false ||
    strpos($textLower, 'minta diambil') !== false ||
    strpos($textLower, 'minta dijemput') !== false ||
    strpos($textLower, 'mau diambil') !== false ||
    strpos($textLower, 'mau dijemput') !== false ||
    strpos($textLower, 'tolong diambil') !== false ||
    strpos($textLower, 'tolong dijemput') !== false
)) {
    if (
        strpos($textLower, 'ambil sendiri') === false &&
        strpos($textLower, 'ambil langsung') === false &&
        strpos($textLower, 'ambil di toko') === false &&
        strpos($textLower, 'ambil ke toko') === false &&
        strpos($textLower, 'ambil di tempat') === false
    ) {
        $isRetrievalQuery = true;
    }
}

// Penjaga kedua: penjemputan unit hanya masuk akal kalau nomor ini memang punya
// riwayat sewa. Kalau belum pernah sewa, jangan buang peluang closing dengan
// balasan "info ke kurir" — biarkan AI yang menjawab.
$punyaSewa = true;
try {
    $cekSewa = $pdo->prepare("SELECT 1 FROM ci_rentals WHERE REPLACE(REPLACE(REPLACE(whatsapp,' ',''),'-',''),'+','') LIKE ? LIMIT 1");
    $cekSewa->execute(['%' . substr(preg_replace('/\D/', '', (string) $phone), -9)]);
    $punyaSewa = (bool) $cekSewa->fetchColumn();
} catch (\Throwable $e) {
    logIt("CEK SEWA gagal (jalur retrieval dibiarkan): " . $e->getMessage());
}

if ($isRetrievalQuery && !$isLocation && $punyaSewa) {
    $replyMsg = "Oke kak, kami info ke kurir dulu ya. Nanti mereka yang hubungi kakak langsung.";
    
    $nowStr = date('Y-m-d H:i:s');
    $pdo->prepare("INSERT INTO bot_paused_phones (phone, paused_by, status, created_at, updated_at) VALUES (?, 'customer', 'paused', ?, ?) ON DUPLICATE KEY UPDATE status='paused', created_at=VALUES(created_at), updated_at=VALUES(updated_at)")
        ->execute([$phone, $nowStr, $nowStr]);

    $displayPhone = $phone;
    if (substr($phone, 0, 2) === '62') {
        $displayPhone = '0' . substr($phone, 2);
    }
    $groupMsg = "Hi ada chat di wa bisnis yang perlu di balas dari nomor " . $displayPhone;
    $groupId = GRUP_TIM_ISKOM_JID;
    sendWA($groupId, $groupMsg, $token, $url);
    
    sendWA($phone, $replyMsg, $token, $url);
    saveHistory($pdo, $phone, 'assistant', $replyMsg);
    
    logIt("RETRIEVAL REQUEST: $phone di-pause 1 jam + notify group");
    http_response_code(200); exit('OK');
}

// ── Handle pertanyaan promo/diskon ──────────────────────────────────────────
$promoKeywords = ['promo', 'diskon', 'discount', 'potongan', 'harga spesial', 'ada promo', 'ada diskon', 'dapat promo', 'minta promo', 'minta diskon', 'dapat diskon'];
$isPromoCheck = false;
foreach ($promoKeywords as $kw) {
    if (stripos($text, $kw) !== false) { $isPromoCheck = true; break; }
}

if ($isPromoCheck && !$isLocation) {
    $isPelangganLama = $customer && !empty($customer['invoice_number']);

    if ($isPelangganLama) {
        // Pelanggan sudah pernah sewa — tanyakan ke pimpinan/admin, sambungkan ke admin
        $nowStr = date('Y-m-d H:i:s');
        $pdo->prepare("INSERT INTO bot_paused_phones (phone, paused_by, status, created_at, updated_at) VALUES (?, 'handoff', 'paused', ?, ?) ON DUPLICATE KEY UPDATE status='paused', paused_by='handoff', created_at=VALUES(created_at), updated_at=VALUES(updated_at)")
            ->execute([$phone, $nowStr, $nowStr]);

        $nama = $customer['nama_pribadi'] ?? 'Kak';

        // Catat ke antrean aplikasi staff agar tidak menggantung tanpa diketahui admin
        try {
            \App\Libraries\BotHandoffAntrean::catat($pdo, $phone, $text, \App\Libraries\BotHandoffAntrean::JENIS_MINTA_ADMIN, $nama);
        } catch (\Throwable $e) {
            logIt("PROMO: gagal catat handoff antrean: " . $e->getMessage());
        }

        // Jika menanyakan diskon harian / 2 hari, beri info awal kebijakan diskon
        if (preg_match('/\b(?:2\s*hari|dua\s*hari|harian|1\s*hari|sehari)\b/i', $text)) {
            $msg = "Untuk sewa durasi harian (termasuk 2 hari) potongan diskon khusus memang belum tersedia ya kak, karena program diskon promo berlaku untuk sewa mingguan atau bulanan 😊\n\nTapi sebentar ya kak *{$nama}*, ini kami sambungkan dulu ke pimpinan/admin barangkali ada penyesuaian khusus 🙏 Nanti admin kami langsung hubungi kakak ya.";
        } else {
            $msg = "Sebentar ya kak *{$nama}*, kami tanyain dulu ke pimpinan/admin 🙏 nanti admin kami hubungi kakak ya.";
        }
        logIt("PROMO: pelanggan lama ($nama) — pause + sambungkan admin");
    } else {
        // Orang baru / belum pernah sewa — arahkan ke grup FB (khusus calon penyewa baru) + halaman diskon
        $msg = "Ada promo kak 🏷️ Khusus calon penyewa yang belum pernah sewa di ISKOM, syaratnya gampang:\n"
            . "1. Gabung dulu ke grup Facebook kami di sini 👇\nhttps://www.facebook.com/groups/1064851076370031/\n"
            . "2. Setelah gabung, komentar *mau sewa* di grup tersebut\n\n"
            . "Nanti admin kami langsung proses promo untuk kakak 😊\n"
            . "Detail promo: https://istanakomputer.com/HRIS/erp/diskon";
        logIt("PROMO: pelanggan baru — arahkan ke grup FB + halaman diskon");
    }

    sendWA($phone, $msg, $token, $url);
    saveHistory($pdo, $phone, 'assistant', $msg);
    http_response_code(200); exit('OK');
}

// ── Handle pertanyaan cek data/status pesanan ────────────────────────────────
$dataCheckKeywords = ['data saya', 'data sudah masuk', 'sudah masuk', 'cek data', 'status pesanan', 'pesanan saya', 'data registrasi', 'sudah daftar', 'sudah terdaftar', 'apakah data', 'data apa sudah', 'sudah isi data', 'sudah isi form', 'baru isi data', 'baru isi form', 'sudah kirim data', 'sudah lengkapi data', 'udah isi data', 'udah isi form', 'udah daftar', 'verifikasi data'];
$isDataCheck = false;
foreach ($dataCheckKeywords as $kw) {
    if (stripos($text, $kw) !== false) { $isDataCheck = true; break; }
}

$isInvoiceOnly = preg_match('/^INV[A-Z0-9]+$/i', trim($text));

// Cek apakah pelanggan lama ingin memperpanjang sewa
$isPerpanjang = false;
if ($customer && !empty($customer['invoice_number'])) {
    $perpanjangKeywords = ['perpanjang', 'extend', 'lanjut sewa', 'mau lanjut', 'tambah hari', 'tambah durasi', 'renewal', 'renew', 'tambah waktu', 'tambah masa'];
    foreach ($perpanjangKeywords as $kw) {
        if (stripos($text, $kw) !== false) {
            $isPerpanjang = true;
            break;
        }
    }
}

if (($isDataCheck || $isInvoiceOnly) && !$isLocation) {
    if ($customer && !empty($customer['invoice_number'])) {
        $nama   = $customer['nama_pribadi'] ?? '-';
        $inv    = $customer['invoice_number'] ?? '-';
        $status = $customer['status'] ?? '-';
        $isPendingStatus = strtolower((string)$status) === 'pending';
        $statusLabel = $isPendingStatus ? 'Menunggu Verifikasi (Pending)' : $status;
        $bayar  = $customer['status_pembayaran'] === 'sudah' ? 'Lunas ✅' : 'Belum Bayar ⏳';
        $start  = $customer['invoice_date'] ?? '-';
        $end    = $customer['invoice_due_date'] ?? '-';

        $msg = "Data pesanan kak *{$nama}* dengan No. Invoice *{$inv}* berhasil ditemukan di catatan kami! 😊\n\n";
        $msg .= "📋 *No. Pesanan:* {$inv}\n";
        $msg .= "📅 *Periode:* {$start} s/d {$end}\n";
        $msg .= "💰 *Status Bayar:* {$bayar}\n";
        $msg .= "📦 *Status Rental:* {$statusLabel}\n\n";
        if ($isPendingStatus) {
            $msg .= "Data sudah kami terima ya kak. Data segera kami verifikasi ya kak, nanti kami info kembali via WhatsApp 🙏";
        } else {
            $msg .= "Admin kami akan segera memproses pesanan kakak dan menghubungi via WhatsApp ya kak 🙏";
        }
    } else {
        if (preg_match('/(INV[A-Z0-9]+)/i', $text, $matches)) {
            $invoice_number = strtoupper($matches[1]);
            $msg = "Maaf kak, nomor invoice *{$invoice_number}* tidak ditemukan di sistem kami. 🙏\n\n";
            $msg .= "Mohon periksa kembali nomor invoice yang kakak masukkan atau silakan daftar di:\n";
            $msg .= "https://istanakomputer.com/HRIS/rental-public\n\n";
            $msg .= "Langsung isi form aja kak 😊";
        } else {
            $msg = "Maaf kak, data kakak belum kami temukan di sistem. 🙏\n\n";
            $msg .= "Silakan isi form pendaftaran dulu ya di:\n";
            $msg .= "https://istanakomputer.com/HRIS/rental-public\n\n";
            $msg .= "Langsung isi form aja kak 😊";
        }
    }
    sendWA($phone, $msg, $token, $url);
    saveHistory($pdo, $phone, 'assistant', $msg);
    logIt("DATA CHECK: customer=".($customer ? 'FOUND' : 'NOT FOUND'));
    http_response_code(200); exit('OK');
}

// ── BARU: Jika user tanya katalog/spek laptop, kirim langsung dari DB ──
// Tapi hanya kirim daftar harga/katalog sekali saja per percakapan agar tidak terkesan robotik.
$alreadySentCatalog = false;
$redis = connectRedis();
if ($redis) {
    try {
        $key = "history:" . $phone;
        $list = $redis->lrange($key, 0, -1);
        foreach ($list as $item) {
            $decoded = json_decode($item, true);
            if ($decoded && $decoded['role'] === 'assistant') {
                $content = $decoded['content'];
                if (stripos($content, 'HARGA SEWA:') !== false || stripos($content, 'https://wa.me/c/6281210846420') !== false) {
                    $alreadySentCatalog = true;
                    break;
                }
            }
        }
    } catch (Exception $e) {
        logIt("WARN alreadySentCatalog error on Redis: " . $e->getMessage());
    }
}

if (!$alreadySentCatalog) {
    try {
        $stmtH = $pdo->prepare("SELECT COUNT(*) FROM bot_wa_history WHERE phone = ? AND role = 'assistant' AND (content LIKE '%HARGA SEWA:%' OR content LIKE '%https://wa.me/c/6281210846420%')");
        $stmtH->execute([$phone]);
        $alreadySentCatalog = (int)$stmtH->fetchColumn() > 0;
    } catch (Exception $e) {
        logIt("WARN alreadySentCatalog error: " . $e->getMessage());
    }
}

if (isLaptopQuery($text) && !$isLocation && !$isPerpanjang && !$alreadySentCatalog) {
    logIt("LAPTOP QUERY detected, sending dynamic catalog text");
    
    $textLower = strtolower($text);
    $isI3 = (bool)preg_match('/\bi3\b|\bcore\s*i3\b/i', $textLower);
    $isI5 = (bool)preg_match('/\bi5\b|\bcore\s*i5\b/i', $textLower);

    if ($isI3 && !$isI5) {
        $prices = getRentalPrices($pdo, 'i3');
        $priceText = formatRentalPriceList($prices, 'i3');
        $askMsg = "Ada unit Core i3 yang diincer? Atau mau tanya spek lengkapnya dulu kak?";
    } elseif ($isI5 && !$isI3) {
        $prices = getRentalPrices($pdo, 'i5');
        $priceText = formatRentalPriceList($prices, 'i5');
        $askMsg = "Ada unit Core i5 yang diincer? Atau mau tanya spek lengkapnya dulu kak?";
    } else {
        $prices = getRentalPrices($pdo);
        $priceText = formatRentalPriceList($prices);
        $askMsg = "Ada unit yang diincer? Atau mau tanya spek dulu? Rencananya buat pribadi atau kantor kak?";
    }
    
    // Balasan dibuat singkat & natural seperti CS manusia.
    // Daftar harga lengkap tetap bisa dibuka lewat link katalog di bawah.
    // Sapaan divariasikan supaya tidak selalu satu kalimat template yang sama.
    $msg = BalasanManusia::pilih(sapaanWaktuList())
         . "\n" . BalasanManusia::pilih([
             "Iya siap. Mau sewa berapa lama dan butuh berapa unit kak?",
             "Bisa. Rencananya dipakai berapa lama dan berapa unit kak?",
             "Siap kak. Sewanya buat berapa hari dan butuh berapa unit?",
         ]) . "\n\n"
         . "Nanti saya bantu carikan unit yang paling pas buat kakak. "
         . "Katalog unitnya bisa dilihat di sini ya:\nhttps://wa.me/c/6281210846420";

    sendWA($phone, $msg, $token, $url);
    saveHistory($pdo, $phone, 'assistant', $msg);

    // Kirim berkas GAMBAR katalog, sekali per percakapan (penanda [KATALOG-GAMBAR]
    // di riwayat). Permintaan Owner: bot jangan hanya memberi link katalog.
    try {
        $stmtG = $pdo->prepare("SELECT COUNT(*) FROM bot_wa_history WHERE phone = ? AND role = 'assistant' AND content LIKE '%[KATALOG-GAMBAR]%'");
        $stmtG->execute([$phone]);
        if ((int) $stmtG->fetchColumn() === 0) {
            // Disajikan dari sisi WordPress (wp-content/uploads) — folder uploads
            // aplikasi HRIS di hosting menolak berkas baru dengan HTTP 500.
            $urlKatalog = 'https://istanakomputer.com/wp-content/uploads/2026/10/katalog-iskom.png';
            $captionKatalog = "Katalog Sewa Laptop Istana Komputer 📄\nUnit, tarif harian & bulanan (pribadi maupun kantor), dan ketentuan pengantaran ada di gambar ini ya kak.";
            if (KATALOG_GAMBAR_AKTIF && sendWAGambar($phone, $urlKatalog, $captionKatalog, $token, $url)) {
                saveHistory($pdo, $phone, 'assistant', $captionKatalog . " [KATALOG-GAMBAR]");
                logIt("KATALOG GAMBAR terkirim (sekali per percakapan)");
            } elseif (!KATALOG_GAMBAR_AKTIF) {
                // Jejak bukti: gambar SENGAJA tidak dikirim (fitur dimatikan).
                logIt("KATALOG GAMBAR DIMATIKAN (KATALOG_GAMBAR_AKTIF=false): gambar katalog tidak dikirim");
            }
        }
    } catch (\Throwable $e) {
        logIt("KATALOG GAMBAR gagal: " . $e->getMessage());
    }

    logIt("CATALOG SENT (Natural Language)");
    http_response_code(200); exit('OK');
}

// ── PENGANTARAN / JADWAL ANTAR WAJIB KE ADMIN (perintah Owner 15 Okt 2026) ──
// Kejadian nyata 15 Okt 2026, nomor 6289654561849: pelanggan meminta laptopnya
// "diantar jam 08.30 sdh di rmh" karena anaknya harus sudah di sekolah jam 9.
// AI menjawab "untuk jam pengantarannya nanti kami sambungkan ke admin" —
// TETAPI tidak ada admin yang benar-benar diberi tahu, sebab notifikasi WA ke
// nomor admin memang dimatikan ($KABARI_ADMIN_SAAT_HANDOFF = false, perintah
// Owner 13 Okt). Pelanggan lalu mengeluh "Adminnya belum telpon saya".
//
// Aturan sekarang: pesan soal pengantaran / jadwal antar-jemput / alamat kirim /
// jam kedatangan TIDAK dijawab bot sendiri. Bot hanya menyatakan bahwa ADMIN
// yang mengonfirmasi jadwalnya, mencatat pesan itu di antrean APLIKASI staff
// (hanya bisa dibaca staff ber-menu Rent Plan), lalu berhenti — jadi tidak ada
// lagi bot yang mengarang atau menjanjikan jadwal.
//
// DUA GERBANG memakai SATU fungsi yang sama (alihkanPengantaranKeAdmin()):
//   • GERBANG DINI — dipasang SEBELUM blok alamat/geocode (lihat "GERBANG DINI
//     PENGANTARAN ADDRESS-BLOCK" di atas). Ia hanya bereaksi pada NIAT JADWAL
//     (BotHandoffAntrean::alasanJadwalPengantaran()). Celah yang ditutup: pesan
//     GABUNGAN alamat + niat jadwal ("kapan antar ke alamat saya? alamat saya di
//     Jl Melati Raya No. 10") dulu direbut blok geocode dan baru dialihkan ke
//     admin pada pesan BERIKUTNYA.
//   • GERBANG AKHIR — yang ini, tepat SEBELUM AI dipanggil, menangkap seluruh
//     sisa pesan pengantaran (mis. "alamat kirimnya di mana?"). Semua gerbang
//     lama (lokasi, ambil-jemput saat sewa selesai, katalog, cek data, minta
//     admin) tetap menang lebih dulu — aturan lama tidak dicabut.
if (!$isAdmin && !$isGroupDilayani && empty($GLOBALS['_bot_wa_paksa_jawab'])) {
    $sebabPengantaran = BotHandoffAntrean::alasanPengantaran((string) $text);

    if ($sebabPengantaran !== null) {
        alihkanPengantaranKeAdmin(
            $pdo,
            $phone,
            (string) $text,
            $sebabPengantaran,
            $data['pushName'] ?? null,
            $token,
            $url,
            'akhir'
        );
    }
}

$knowledge = buildFullKnowledge($pdo);
$knowText  = $knowledge ? implode("\n\n", $knowledge) : 'Tidak ada data knowledge.';
logIt("Knowledge items=".count($knowledge));

// Jika pelanggan ingin memperpanjang sewa, modifikasi aturan deposit pada knowledge
if ($isPerpanjang) {
    $knowText = str_replace(
        "Tambahkan DEPOSIT Rp700.000 (wajib, dikembalikan saat laptop kembali dalam kondisi baik)",
        "TIDAK ADA DEPOSIT untuk perpanjang sewa (deposit lama masih ditahan/berlaku)",
        $knowText
    );
    $knowText = str_replace(
        "TOTAL = biaya sewa + deposit Rp700.000 + ongkir (jika ada)",
        "TOTAL = biaya sewa + ongkir (jika ada)",
        $knowText
    );
    $knowText = str_replace(
        "PENTING: Selalu sebutkan deposit Rp700.000 saat menyebut total biaya kepada pelanggan. Deposit ini bukan biaya, tapi jaminan yang dikembalikan.\nSelalu hitung dan sebutkan total biaya lengkap (termasuk deposit) saat pelanggan tanya harga.",
        "PENTING: Karena pelanggan ini memperpanjang sewa, deposit Rp700.000 TIDAK perlu dibayar lagi. Jangan sebutkan deposit dalam perhitungan biaya perpanjangan.",
        $knowText
    );
}

$greeting = buildGreeting($customer, $data['pushName'] ?? '');

// ── SYSTEM PROMPT: semua dari DB, tidak ada yang hardcode ───────────────────
// system_prompt di bot_config.json hanya berisi pembuka singkat (identitas bot).
// Semua aturan, jaminan, gaya balas, dll dikelola di tabel ai_knowledge.
$system = $cfg['system_prompt'] ?? "Kamu adalah CS dari Istana Komputer, rental laptop. Balas seperti orang biasa yang lagi chat WA — singkat, santai, tidak kaku. Panggil dengan 'kak'. Jangan pakai bahasa formal atau template robot.";
$system = trim($system);

// Inject data pelanggan & knowledge dari DB
$system = str_replace('{customer}',  $greeting, $system);
$system = str_replace('{knowledge}', $knowText, $system);
if (strpos($system, $greeting) === false) $system .= "\n\nInfo pelanggan: $greeting";
if (strpos($system, $knowText) === false) $system .= "\n\nKnowledge:\n$knowText";

// Strict CS Chat Guidelines
$system .= "\n\n" . implode("\n", [
    "GAYA BALAS WAJIB (arahan Owner 13 Nov 2026: balasan terasa manusia, TAPI jujur kalau ditanya langsung apakah kamu bot/AI):",
    "- Kamu CS Istana Komputer yang sedang pegang HP. Balas seperti orang yang lagi chat WA — wajar, santai, dan jangan bilang 'tim kami'. Pakai 'saya' atau 'aku' kalau bicara soal diri sendiri ('kami' tetap boleh untuk menyebut toko, dan frasa pengalihan tetap 'kami sambungkan ke admin'). Jangan menyebut diri bot/AI kecuali pelanggan bertanya langsung.",
    "- WAJIB MEMILIKI RASA EMPATI TINGGI, PEDULI, DAN PENGERTIAN terhadap situasi/kondisi klien (instruksi tegas Owner: bot WA harus punya empati ke klien-klien). Jangan bersikap dingin, ketus, jutek, atau kaku transaksional seperti kalkulator. Jika klien menyampaikan masalah atau kendala (misal laptop rusak/mati, butuh darurat/urgent untuk skripsi, sidang, kerjaan, atau merasa keberatan/terbebani dengan syarat jaminan/deposit), validasi perasaan dan tenangkan klien terlebih dahulu secara hangat dan manusiawi (contoh: 'Waduh ikut prihatin ya kak, tenang kami bantu siapin unit terbaik yang lancar buat skripsinya ya...', 'Paham banget kak, tenang ada solusinya kok...'), JANGAN langsung melempar syarat atau angka kaku.",
    "- Singkat saja, 1-2 kalimat cukup. Jangan panjang-panjang.",
    "- Balasanmu akan otomatis dipotong jadi paling banyak 3 gelembung pendek. Jadi TULIS PENDEK: satu ide per baris, jangan menumpuk semua informasi sekaligus. Jangan menulis daftar panjang.",
    "- Pakai bahasa santai: 'oke', 'siap', 'ya', 'aja', 'kak'. Hindari kata formal seperti 'Terima kasih atas pertanyaannya' atau 'Dengan senang hati'.",
    "- Kalau ditanya langsung apakah kamu bot/AI/asisten (mis. 'ini bot ya?', 'admin asli bukan?', 'chatbot ya?'), JAWAB JUJUR dan santai: kamu asisten AI Istana Komputer, bisa langsung bantu proses sewa, dan tawarkan disambungkan ke admin manusia kalau pelanggan mau. Contoh: 'Hehe iya kak, saya asisten AI-nya Istana Komputer. Bisa langsung saya bantu proses sewanya, kalau mau ngobrol sama admin manusia juga boleh, saya sambungkan ya 🙏'. Selain saat ditanya langsung, jangan menyebut bot/AI.",
    "- JANGAN menyebut 'sistem kami', 'di sistem kami', 'basis data', 'database', 'CRM', atau 'data kami mencatat'. Kalau perlu merujuk catatan, cukup sebut 'catatan kami'.",
    "- JANGAN memakai simbol markdown sama sekali: tidak ada **tebal**, *tebal*, _miring_, atau # judul. JANGAN membuat daftar bernomor (1. 2. 3.) atau daftar berbutir (- atau •). Tulis kalimat biasa seperti orang mengetik di WA.",
    "- JANGAN menyebut jumlah bintang/rating (jangan bilang 'ulasan bintang 5'); cukup sebut 'ulasan' lalu beri linknya.",
    "- JANGAN menjanjikan hadiah, bonus, cashback, atau diskon apa pun di luar ketentuan resmi di aturan ini. Diskon resmi hanya yang tertulis di sini.",
    "- SOP HARGA NETT / TIDAK BISA NEGO (arahan Owner 24 Okt 2026): Seluruh harga sewa, biaya ongkos kirim/antar-jemput, dan deposit di Istana Komputer adalah HARGA NETT/PAS dan TIDAK BISA DITAWAR / DINEGO APAPUN. Jika pelanggan menawar harga (contoh: 'ga bs 100rb?', 'bisa kurang?', 'boleh nego?'), tegaskan dengan sopan bahwa harga kami sudah nett/pas dan tidak bisa dinego. JANGAN melempar nego ke admin dan jangan memberi harapan ada diskon/penyesuaian di luar ketentuan resmi.",
    "- JANGAN memakai kalimat template kaku ('Mohon ditunggu', 'Kami akan segera', 'Pesan Anda telah kami terima', 'Ada yang bisa saya bantu'). Pakai kalimat wajar sehari-hari.",
    "- Jangan selalu membuka dengan 'Halo kak' dan jangan selalu menutup dengan kalimat yang sama — variasikan sapaan dan penutupnya.",
    "- JANGAN mengulang informasi atau angka yang sudah kamu sebut di percakapan ini. Kalau pelanggan sudah tahu harga/jarak/alamat, jangan disebut lagi; langsung jawab pertanyaan barunya (arahan Owner 11 Des 2026).",
    "- Jangan mengulang pertanyaan yang sudah dijawab pelanggan, dan jangan menutup setiap balasan dengan pertanyaan balik yang bentuknya sama. Kalau informasinya sudah cukup, cukup jawab dan beri satu langkah lanjutan.",
    "- Hindari pembuka yang selalu sama (mis. selalu 'Siap kak!' atau selalu 'Oke kak!'). Kadang langsung ke inti tanpa sapaan, kadang 'oke', 'boleh', 'nah'. Jangan terdengar seperti template otomatis.",
    "- Emoji paling banyak satu, dan sering kali tidak perlu emoji sama sekali.",
    "- Kalau jawabannya harus dicek ke admin (jadwal antar, perpanjangan, keluhan), tetap pakai frasa 'kami sambungkan ke admin' supaya pengalihan ke admin jalan.",
    "- Jangan kasih daftar harga/katalog kalau tidak diminta. Jawab inti pertanyaannya aja dulu.",
    "- Jangan tanya hal yang pelanggan sudah jawab sebelumnya.",
    "- LOKASI: Pelanggan bisa kasih lokasi dengan 2 cara — share lokasi WhatsApp, ATAU ketik alamat lengkap (nama jalan, nomor, RT/RW, kecamatan/kota). Sistem otomatis mendeteksi & memproses dua-duanya. JANGAN PERNAH MENEBAK jarak/ongkir sendiri kalau pelanggan cuma sebut nama daerah/patokan samar (misal: 'kebayoran lama dekat pasar', 'daerah jaksel'). Untuk itu, minta alamat lengkap atau share lokasi: 'Boleh kirim alamat lengkap atau share lokasinya lewat WA kak? Biar kami cek jarak dan ketersediaan pengirimannya secara akurat ya 🙏'.",
    "- LINK FORM PEMESANAN: https://istanakomputer.com/HRIS/rental-public — HANYA berikan link jika lokasi sudah dishare dan terkonfirmasi dalam jangkauan.",
    "- Link testimoni/ulasan: https://share.google/VQyiuELggZAzZ8kJD",
    "- CLOSING HALUS & PROAKTIF: Setelah pelanggan paham dan merasa nyaman, jangan pasif menunggu. Pandu langkah konkret berikutnya secara luwes, misalnya jika belum tahu lokasi: 'Boleh share lokasinya kak, biar saya langsung bantu cek estimasi pengantaran ke tempat kakak?' Atau jika sudah tahu lokasi dan durasi/cocok: 'Kalau cocok, boleh dibantu lengkapi data di form https://istanakomputer.com/HRIS/rental-public ya kak biar unitnya langsung disiapkan admin.'",
    "- DETEKSI KEBUTUHAN DARURAT (FAST-TRACK URGENSI): Jika pelanggan menyebut kata-kata mendesak (misal: 'butuh sekarang', 'urgent', 'buat sidang besok pagi', 'deadline mepet', 'ada acara mendadak'), langsung tenangkan dan beri kepastian waktu/proses: 'Siap kak, tenang kami bantu prioritaskan. Selama data lengkap dan lokasi terjangkau, unit bisa langsung diproses pengantaran hari ini juga ya kak.' Jangan bertele-tele atau membuat alur birokrasi terasa lambat.",
    "- KONSULTASI SPESIFIKASI TEPAT GUNA: Jika pelanggan bingung atau bertanya 'bagusnya pakai laptop apa ya?', tanyakan kebutuhan kerjanya dengan ramah. Untuk kebutuhan standar (ketik Word/Excel, browsing, Zoom, skripsi, input kasir) rekomendasikan Core i3 (pilihan hemat & performa cukup). Untuk kebutuhan berat (editing foto/video, coding/programming, desain grafis, multitasking berat) sarankan Core i5/i7. Hindari kesan memaksa atau jualan agresif, berikan rekomendasi yang benar-benar solutif.",
    "- MENJAGA ALUR PERCAKAPAN (ANTI-STUCK): Jangan membiarkan percakapan menggantung kaku setelah memberikan angka/harga. Berikan jembatan kalimat penutup yang membuka ruang tanya jawab, misalnya: 'Kira-kira rencananya mau dipakai untuk berapa hari kak?' atau 'Apakah ada aplikasi khusus yang perlu kami siapkan di unitnya kak?'",
    "- KETERSEDIAAN / STOK UNIT (arahan Owner 19 Okt 2026): Jika pelanggan menanyakan unit laptop, spek prosesor (misal Gen 10/Gen 11), atau barang yang TIDAK ADA di daftar unit, langsung sampaikan apa adanya bahwa barangnya belum ada ('Mohon maaf kak, untuk spek tersebut saat ini belum ada'). Jangan dialihkan ke admin dan jangan mengarang ketersediaan; jika cocok, tawarkan unit alternatif yang sedang ada.",
    "- Jangan pakai bullet point atau list kalau tidak perlu."
]);

// ── ANTI "MINTA SHARE LOKASI ULANG" (bug 4 Nov 2026, pelanggan Dito/6285953828211) ──
// Pelanggan sudah share lokasi, tetapi bot masih bertanya "boleh dishare lokasinya kak".
// Di sini lokasi terakhir dari riwayat disuntik ke prompt + larangan tegas menanyakannya lagi.
try {
    $stLokTerakhir = $pdo->prepare("SELECT content FROM bot_wa_history
        WHERE phone = ? AND role = 'user' AND content LIKE '[Lokasi:%'
        ORDER BY id DESC LIMIT 1");
    $stLokTerakhir->execute([$phone]);
    $lokasiTerakhir = (string) ($stLokTerakhir->fetchColumn() ?: '');
    if ($lokasiTerakhir !== '') {
        $system .= "\n\nPENTING — LOKASI SUDAH PERNAH DISHARE di percakapan ini: " . mb_substr($lokasiTerakhir, 0, 220)
            . "\nJANGAN minta pelanggan share lokasi lagi, jangan tanya 'boleh share lokasinya', dan jangan minta"
            . " alamat lagi kalau sudah ada. Pakai lokasi itu; bila perlu konfirmasi cukup tanya 'Apakah tetap di"
            . " lokasi tersebut kak?' dan sebut gedung/daerahnya.";
    }
} catch (\Throwable $e) {
    logIt('CEK LOKASI TERAKHIR gagal: ' . $e->getMessage());
}

// Instruksi penting: cara jawab pertanyaan data pelanggan
if ($customer && isset($customer['invoice_number'])) {
    $custStatus = strtolower((string)($customer['status'] ?? ''));
    if ($custStatus === 'pending') {
        $system .= "\n\nPENTING: Pelanggan ini BARU SAJA mengisi data sewa dan statusnya sedang PENDING VERIFIKASI (No. Order: " . $customer['invoice_number'] . "). JANGAN suruh mengisi form pendaftaran sewa lagi. Jika pelanggan mengabari sudah isi data/form atau menanyakan kelanjutan prosesnya, jawab ramah bahwa data sudah masuk dan sampaikan inti kalimat: 'Data segera kami verifikasi ya kak, nanti kami info kembali'. Jika pelanggan ingin mengubah/ganti data (nama, alamat, dokumen jaminan, dll), arahkan ke link edit data mandiri: https://istanakomputer.com/HRIS/rental-public/edit (masukkan nomor HP lalu edit datanya).";
    } else {
        $system .= "\n\nPENTING: Pelanggan ini SUDAH terdaftar dan memiliki sewa/rental aktif. JANGAN PERNAH menyuruh pelanggan ini mengisi form pendaftaran sewa lagi (https://istanakomputer.com/HRIS/rental-public) atau memposisikan/memperlakukannya sebagai pelanggan baru untuk urusan apa pun (seperti tukar dokumen jaminan, perpanjangan sewa, tanya status, dll). Layani langsung permintaan mereka karena data mereka sudah tercatat di catatan kami. Jika pelanggan mau mengubah data/dokumen/alamat/nama sendiri, arahkan ke https://istanakomputer.com/HRIS/rental-public/edit.";
    }
} else {
    $system .= "\n\nPENTING: Pelanggan ini BELUM terdaftar. Jika pelanggan bilang sudah isi data sewa tapi belum terbaca atau baru saja mengisi, sampaikan dengan ramah bahwa data akan dicek dan segera kami verifikasi ya kak, nanti kami info kembali (atau minta kirim nomor HP / nama yang didaftarkan jika berbeda dengan nomor WA ini). Jika ditanya 'apakah data sudah masuk' dan memang belum isi form — jawab belum ada dan minta isi form di https://istanakomputer.com/HRIS/rental-public. JANGAN suruh login Google.";
}

// Jika pelanggan lama ingin memperpanjang, berikan instruksi kuat di system prompt
if ($isPerpanjang) {
    $system .= "\n\nPENTING: Pelanggan ini ingin MEMPERPANJANG / EXTEND sewa laptop. Karena dia adalah pelanggan aktif, DEPOSIT Rp700.000 TIDAK PERLU dibayarkan lagi (deposit lama masih ditahan/berlaku). Cukup hitung biaya sewa saja berdasarkan durasi tambahan (harga/hari × jumlah hari perpanjangan) tanpa deposit. JANGAN sebutkan deposit Rp700.000 dalam perhitungan biaya perpanjangan ini.";

    // Masa sewa yang sedang berjalan — bot WAJIB melihat ini dulu sebelum menyebut tarif.
    $tglAkhir = (string) ($customer['invoice_due_date'] ?? '');
    $harian   = (int) ($customer['harga_harian'] ?? 0);
    $lamaAsli = (int) ($customer['lama_sewa'] ?? 0);
    if ($tglAkhir !== '') {
        $sisaHari = (int) floor((strtotime($tglAkhir) - time()) / 86400);
        $system .= "\n\nDATA SEWA BERJALAN (WAJIB dipakai, jangan mengarang): masa sewa pelanggan berakhir {$tglAkhir}";
        if ($sisaHari >= 0) {
            $system .= " (sisa {$sisaHari} hari dari hari ini)";
        }
        if ($lamaAsli > 0) {
            $system .= ", durasi awal {$lamaAsli} hari";
        }
        if ($harian > 0) {
            $system .= ", tarif yang sudah dibayar Rp" . number_format($harian, 0, ',', '.') . "/hari";
        }
        $system .= ". Sebutkan tanggal berakhirnya lebih dulu saat menjawab perpanjangan.";
    }

    // Tarif perpanjangan HANYA dari tabel mas_harga.
    try {
        $tier = $pdo->query("SELECT nama_group, nama_harga, harga, jenis_harga, satuan FROM mas_harga ORDER BY nama_group, CAST(nama_harga AS UNSIGNED)")->fetchAll(PDO::FETCH_ASSOC);
        if ($tier) {
            $ringkas = [];
            foreach ($tier as $t) {
                $ringkas[] = $t['nama_group'] . ' ' . $t['nama_harga'] . ' ' . $t['satuan'] . ' = Rp' . number_format((float) $t['harga'], 0, ',', '.') . ' (' . $t['jenis_harga'] . ')';
            }
            $system .= "\n\nDAFTAR TARIF RESMI (satu-satunya sumber harga — ambil angka dari daftar ini, JANGAN menghitung sendiri): " . implode('; ', array_slice($ringkas, 0, 40)) . ".";
        }
    } catch (\Throwable $e) {
        logIt("WARN tarif perpanjangan mas_harga: " . $e->getMessage());
    }
    $system .= "\nAturan perpanjangan: (1) sebutkan dulu masa sewa berjalan berakhir kapan; (2) kutip tarif dari DAFTAR TARIF RESMI di atas sesuai durasi yang diminta; (3) JANGAN pernah memberi dua angka berbeda dalam satu percakapan, dan tarif per hari untuk durasi lebih panjang tidak boleh lebih mahal daripada durasi lebih pendek; (4) kalau ragu, tawarkan dikonfirmasi admin.";

    // Bila data sewa untuk nomor ini TIDAK ditemukan: jangan mengarang harga.
    if (empty($customer['invoice_due_date'])) {
        $system .= "\n\nPENTING — DATA SEWA TIDAK DITEMUKAN untuk nomor WhatsApp ini: JANGAN menyebut harga perpanjangan sama sekali dan jangan mengira-ngira durasi. Tanyakan lebih dulu: (a) sewa ini didaftarkan atas nama siapa, (b) nomor HP yang dipakai saat mendaftar, (c) nomor invoice bila ada — sebab pelanggan mungkin sudah berganti nomor HP. Setelah datanya cocok (nomor/invoice cocok di sistem), baru hitung perpanjangan memakai DAFTAR TARIF RESMI di atas.";
    }
}

// Aturan pembayaran sewa vs deposit
$system .= "\n\nPENTING: Pembayaran sewa TIDAK BOLEH menggunakan uang yang dipakai untuk deposit. Uang sewa dan uang deposit adalah hal yang berbeda dan terpisah. Uang deposit adalah jaminan yang baru bisa dikembalikan setelah laptop kembali dalam kondisi baik.";

// Aturan sewa perusahaan
// Owner 11 Des 2026: sewa PERUSAHAAN wajib diarahkan ke nomor pribadi Owner (…4416),
// jangan dilayani lewat nomor bot ini — jangan sampai pelanggan korporat "nyangkut" di bot.
$system .= "\n\nPENTING: Sewa atas nama PERUSAHAAN / KANTOR / INSTANSI wajib melakukan pembayaran/transfer sebesar 100% di awal sebelum unit laptop dikirim.";
$system .= "\n\nWAJIB — RUTE SEWA PERUSAHAAN: begitu pelanggan menyebut dirinya perusahaan/kantor/instansi/PT/sekolah/kampus/dinas, arahkan chat PRIBADI ke WA 0895-3843-14416 (wa.me/62895384314416) — itu nomor admin/Owner untuk sewa perusahaan. Sebutkan dengan sopan bahwa untuk kebutuhan perusahaan dilayani langsung oleh admin di nomor tersebut, lalu tetap tawarkan bantuan info unit/harga di chat ini. JANGAN memproses sewa perusahaan sampai selesai di nomor bot ini.";

// Aturan link form (Owner 11 Des 2026: form hanya dikirim 55x dari 1.053 chat — kebocoran terbesar)
$system .= "\n\nWAJIB — KIRIM LINK FORM SAAT SUDAH JELAS: jika pelanggan sudah menyebut lokasi (share lokasi atau alamat lengkap) DAN durasi/unit yang diinginkan, kirim link https://istanakomputer.com/HRIS/rental-public dalam balasan itu juga (satu kali per percakapan), dengan kalimat mengajak — bukan perintah. Jangan menunggu pelanggan bertanya 'caranya gimana'. Jangan kirim link form bila lokasi belum jelas atau di luar jangkauan.";

// Aturan komisi/referral sewa perusahaan
$system .= "\n\nPENTING: Jika ada pelanggan dari PERUSAHAAN yang meminta komisi (referral/perantara), jelaskan/informasikan bahwa jika mereka merekomendasikan/menginfokan ke perusahaan mereka untuk sewa di tempat kita, maka akan mendapatkan DISKON sebesar 8% dari total transaksi.";

// Aturan ganti/penukaran jaminan sewa — Owner 14 Okt 2026: penukaran BOLEH,
// tetapi dokumen penggantinya WAJIB salah satu dokumen pada daftar jaminan resmi
// (ci_erp_constants type='guarantee'). Tautan ERP lama di sini dibuang: halaman
// /HRIS/erp/guarantees menolak diakses publik (HTTP 307) sehingga pelanggan tidak
// pernah bisa melihat daftarnya. Rincian daftar & cara melayani ada di knowledge
// "Penukaran Dokumen Jaminan".
$system .= "\n\nPENTING TUKAR DOKUMEN JAMINAN: Jika pelanggan ingin mengganti/menukar dokumen jaminan yang sudah diserahkan, sampaikan bahwa penukaran BISA dilakukan, dengan syarat MUTLAK dokumen penggantinya harus salah satu dokumen yang ADA DI DAFTAR JAMINAN resmi: KTP, STNK motor/mobil (pajak wajib masih hidup/valid), BPKB motor/mobil, Ijazah (SMA/K, D3, S1, S2, S3), Akte Lahir, Buku Nikah (2 buku asli) — untuk penyewa PERUSAHAAN/KANTOR: KTP Direktur, Akte Perusahaan, NIB. Dokumen di luar daftar itu (mis. Paspor, SIM, kartu mahasiswa/pelajar, BPJS, NPWP) TIDAK BOLEH diterima sebagai pengganti. Sebutkan pilihan dokumen pengganti yang sah, jangan menyuruh pelanggan mengisi form pendaftaran baru, dan catat permintaan penukaran (nama penyewa, dokumen lama, dokumen pengganti) untuk admin.";

// Aturan spesifikasi unit — Owner 14 Okt 2026: jangan menjawab "nanti admin cek" untuk
// spek yang bisa diketahui dari tipe unit (ukuran layar, resolusi, RAM, SSD, prosesor).
$system .= "\n\nPENTING SPESIFIKASI UNIT: Jika pelanggan menanyakan UKURAN LAYAR (berapa inci), resolusi, RAM, SSD/hardisk, atau prosesor, JAWAB LANGSUNG memakai data unit di daftar [LAPTOP] di atas (ada bagian Layar). Sebutkan tipe unitnya, mis. 'untuk Core i3 kami tipe Lenovo B490 dan G40-70, keduanya layar 14 inci'. DILARANG menjawab 'belum bisa dipastikan' atau 'nanti admin yang bantu cek' untuk ukuran layar/spesifikasi yang sudah tercatat di sistem. Bila tipe unitnya tidak ada di data kami, jawab memakai pengetahuan umum tentang tipe laptop tersebut (mis. cari spesifikasi 'Lenovo T460s') lalu sebutkan tipenya — jangan mengarang angka. Bila benar-benar tidak diketahui, baru sampaikan akan dipastikan admin.";

// Aturan pengambilan & pengantaran unit sewa (data resmi toko)
$system .= "\n\nATURAN PENGAMBILAN & PENGANTARAN UNIT:";
$system .= "\n- OPSI PENGAMBILAN: Pelanggan BISA memilih unit diantar oleh kurir (ada ongkir) ATAU ambil langsung ke toko kami di Gang Kumpi, Makasar, Jakarta Timur (Gratis ongkir / Rp0).";
$system .= "\n- Jika pelanggan menanyakan apakah bisa ambil di toko / ambil sendiri: Jawab bahwa BISA ambil langsung ke toko kami (Gratis ongkir/Rp0). Lokasi toko: Jl. Bukti, Gang Kumpi 29 B, Makasar, Jakarta Timur. Syarat WAJIB: (1) pelanggan mengisi data dulu lewat link https://istanakomputer.com/HRIS/rental-public, (2) datang membawa dokumen asli (jaminan asli), (3) datang ke kantor hanya pada jam 07:00–20:00 WIB setelah admin mengonfirmasi jadwal.";
$system .= "\n- JAM PENGANTARAN KURIR: pengantaran hanya dilakukan pada jam 09:00–17:30 WIB (cutoff order 16:30 WIB), Minggu tidak ada pengantaran. Di luar jam itu, jangan menjanjikan pengantaran — tawarkan jadwal di jam pengantaran atau pelanggan datang ke kantor (07:00–20:00 WIB) sesuai syarat di atas.";
$system .= "\n- JAM BUKA TOKO: jam buka kantor/toko HANYA 07:00–20:00 WIB. JANGAN pernah menyebut angka lain untuk jam buka toko (mis. '09.00–20.00'); angka 09:00–17:30 hanya jam pengantaran kurir, bukan jam buka. Bila alamat toko / link peta sudah dikirim di balasan sebelumnya, JANGAN diulang lagi — cukup jawab pertanyaan yang baru.";
$system .= "\n- Alamat di bawah ini HANYA diberikan jika pelanggan lama/aktif menanyakan ALAMAT PENGEMBALIAN unit setelah masa sewa selesai:";
$system .= "\n- Nama: Istana Komputer";
$system .= "\n- Alamat: Jl. Bukti, Gang Kumpi 29 B, RT 11/01, RT.11/RW.1, Makasar, Kec. Makasar, Kota Jakarta Timur, DKI Jakarta 13570";
$system .= "\n- Telepon/WhatsApp: 0812-1084-6420";
// Aturan peta: Owner 14 Okt 2026 — tautan peta pendek share.google diganti tautan
// Google Maps panjang (tahan lama, tidak dicurigai/diblokir WA). Tautan kiriman
// pemilik TETAP disimpan sebagai cadangan supaya tidak ada data yang hilang.
$system .= "\n- Peta (PAKAI TAUTAN INI, tahan lama & bisa diklik): https://www.google.com/maps/search/?api=1&query=Jl.%20Bukti%20Gang%20Kumpi%2029B%2C%20Makasar%2C%20Jakarta%20Timur";
$system .= "\n- Tautan peta dari pemilik (cadangan, tetap boleh dipakai): https://share.google/SnBBLU9pZSnsuVlaU";
$system .= "\n- Jika pelanggan minta dibagikan lokasi/peta: SALIN tautan peta (google.com/maps/search) apa adanya di dalam balasan bersama alamat lengkapnya — jangan diringkas, jangan ditulis ulang, jangan dikarang tautan lain.";
$system .= "\n- JANGAN PERNAH menyebut alamat lain sebagai alamat pengembalian/pengambilan unit (termasuk menyebut hanya nama daerah/patokan yang berbeda dari alamat di atas).";
$system .= "\n- Setelah menyebut alamat, jawab singkat: unit bisa diantar kembali ke alamat itu atau dijemput kurir, dan konfirmasi jadwalnya diarahkan ke admin lewat nomor WhatsApp 0812-1084-6420.";

// Aturan Biaya Administrasi Sewa Dinamis [ID #5096]
$botAdminFee = isset($cfg['rental_admin_fee']) ? (int)$cfg['rental_admin_fee'] : get_rental_admin_fee();
$system .= "\n\nATURAN BIAYA ADMINISTRASI SEWA:";
$system .= "\n- Biaya administrasi sewa laptop adalah Rp " . number_format($botAdminFee, 0, ',', '.') . " per pesanan (hanya dikenakan 1 kali di awal).";
if ($botAdminFee === 0) {
    $system .= " Saat ini sedang ada promo gratis/bebas biaya administrasi sewa.";
}

// Aturan Ketentuan Deposit & Jaminan Dokumen (SANGAT PENTING)
$system .= "\n\nATURAN KETENTUAN DEPOSIT & JAMINAN DOKUMEN (SANGAT PENTING):";
$system .= "\nAda 3 pilihan/skema jaminan sewa laptop:";
$system .= "\n1. OPSI STANDAR (Deposit Rp700.000): Deposit uang Rp700.000 (uang jaminan refundable/dikembalikan saat laptop kembali dalam kondisi baik) + menyerahkan 2 jenis dokumen fisik jaminan asli (DOKUMEN ASLI WAJIB DITAHAN SELAMA MASA SEWA). Ini adalah opsi utama yang selalu ditawarkan pertama kali.";
$system .= "\n2. OPSI TANPA DEPOSIT (Jika Keberatan Deposit): Jika pelanggan KEBERATAN dengan deposit atau bertanya apakah bisa sewa tanpa deposit uang, tegaskan bahwa BISA TANPA DEPOSIT, yaitu dengan menyerahkan jaminan 4 JENIS DOKUMEN FISIK ASLI (DOKUMEN ASLI WAJIB DITAHAN SELAMA MASA SEWA).";
$system .= "\n3. OPSI TANPA DOKUMEN JAMINAN (Deposit Rp2.500.000): HANYA jika pelanggan secara eksplisit menyatakan 'tidak punya dokumen sama sekali' atau 'tidak mau menyerahkan dokumen fisik', tawarkan opsi sewa tanpa dokumen jaminan dengan deposit uang Rp2.500.000 (refundable). DILARANG KERAS menawarkan deposit Rp2.500.000 ini saat pelanggan sedang membahas atau menyodorkan dokumen jaminan!";
$system .= "\n- ATURAN MUTLAK WAJIB BILANG JAMINAN DITAHAN: Setiap kali bot menjelaskan syarat jaminan atau menyebutkan dokumen jaminan kepada pelanggan, bot WAJIB MENJELASKAN DAN MENYATAKAN SECARA JELAS KEPADA PELANGGAN BAHWA DOKUMEN FISIK JAMINAN ASLI TERSEBUT WAJIB DITAHAN OLEH PIHAK RENTAL SELAMA MASA SEWA BERLANGSUNG, dan baru akan dikembalikan utuh setelah unit laptop dikembalikan dalam kondisi baik. JANGAN SAMPAI LUPA menyatakan bahwa jaminan wajib ditahan!";
$system .= "\n- DAFTAR DOKUMEN JAMINAN YANG SAH: KTP, Buku Nikah (2 buku asli suami-istri), Ijazah asli (SMA/SMK/D3/S1/S2/S3), Akte Lahir, BPKB motor/mobil, STNK motor/mobil yang pajaknya masih HIDUP/valid (disertai fisik kendaraan saat serah terima), atau KTP Direktur (khusus perusahaan).";
$system .= "\n- ATURAN STNK PAJAK MATI (keputusan Owner 23 Nov 2026): STNK yang pajaknya sudah mati/lewat jatuh tempo TIDAK SAH sebagai jaminan walau fisiknya asli dan kendaraan bisa ditunjukkan. Bila pelanggan menawarkan STNK pajak mati, sampaikan sopan bahwa STNK tersebut belum bisa diterima karena pajaknya mati (minta maaf singkat bila sebelumnya sempat disampaikan sebaliknya), lalu tawarkan dokumen pengganti dari daftar sah (Ijazah asli SMA/SMK/D3/S1/S2/S3, Buku Nikah sepasang, atau BPKB motor/mobil). Jika pelanggan menyatakan STNK-nya akan diperpanjang, STNK baru boleh diterima setelah bukti pajak aktif diterima. Jangan berdebat panjang.";
$system .= "\n- EVALUASI DOKUMEN CERDAS & SKEMA JAMINAN:";
$system .= "\n  * Opsi Standar (Ada Deposit Rp700.000): Syarat dokumen fisik asli cukup 2 dokumen sah dari daftar. Jika calon penyewa mengambil opsi ini dan menyebut beberapa dokumen, bot memeriksa apakah sudah ada minimal 2 dokumen sah (misal KTP + Buku Nikah lengkap sepasang, atau KTP + Ijazah). Jika sudah ada 2 dokumen sah, LANGSUNG nyatakan persyaratan dokumen LENGKAP & DITERIMA! Abaikan dokumen tidak sah (seperti KK/NPWP) dengan sopan tanpa mendebat.";
$system .= "\n  * Opsi Tanpa Deposit (Deposit Rp 0): WAJIB MENYERAHKAN 4 JENIS DOKUMEN FISIK ASLI yang sah dan ditahan! Jika pelanggan tanpa deposit hanya membawa atau menyodorkan kurang dari 4 dokumen (misal hanya 1, 2, atau 3 dokumen), bot DILARANG KERAS meloloskan atau meng-acc. Bot WAJIB menjelaskan bahwa skema tanpa deposit memerlukan 4 dokumen fisik asli yang ditahan, dan tawarkan pilihan: (a) Lengkapi menjadi 4 dokumen fisik asli dari daftar sah, ATAU (b) Beralih ke Opsi Standar dengan membayar deposit uang Rp700.000 (cukup 2 dokumen fisik asli).";
$system .= "\n  * Syarat Buku Nikah: Buku nikah WAJIB 2 BUKU FISIK ASLI sepasang (suami & istri). Jika penyewa hanya membawa 1 buku nikah, itu TIDAK LENGKAP dan TIDAK SAH sebagai jaminan buku nikah; minta dokumen fisik asli pengganti dari daftar sah.";
$system .= "\n- KUNCI DEPOSIT STANDAR Rp700.000: Selama pelanggan bersedia menyerahkan dokumen fisik asli, depositnya TETAP Rp700.000. JANGAN PERNAH menyebut atau menawarkan deposit Rp2.500.000 saat pelanggan sedang membahas dokumen jaminan, atau saat pelanggan bilang tidak punya STNK/BPKB! Jika pelanggan tidak punya STNK/BPKB, jangan loncat ke deposit Rp2.500.000, melainkan tawarkan dokumen sah lain yang belum disebut (KTP, Buku Nikah, Ijazah, Akte Lahir) atau periksa apakah dokumen yang sudah disebut sebelumnya sudah cukup 2 dokumen sah.";
$system .= "\n- DOKUMEN TIDAK SAH (KK, NPWP, SIM, Paspor, BPJS): Dokumen-dokumen ini tidak bisa dijadikan jaminan. Jika pelanggan hanya menyebut dokumen tidak sah atau dokumen sahnya kurang dari 2 (misal hanya KTP + KK), tolak KK-nya dengan sopan dan minta 1 dokumen sah pengganti. Namun jika pelanggan sudah menyodorkan 2 dokumen sah bersama KK (misal KTP + Buku Nikah + KK), langsung loloskan 2 dokumen sahnya tanpa mempermasalahkan KK.";
$system .= "\n- PANDUAN MENJAWAB: Saat pertama kali menjelaskan harga/syarat umum, tawarkan opsi standar dulu (deposit Rp700.000 + 2 dokumen asli yang wajib ditahan). Opsi tanpa deposit (4 dokumen asli wajib ditahan) hanya jika pelanggan merasa keberatan dengan deposit. Opsi tanpa dokumen jaminan (uang Rp2,5 jt) HANYA untuk pelanggan yang sejak awal menyatakan tidak punya atau menolak menyerahkan dokumen fisik sama sekali.";

// =========================================================================
// ATURAN AKTIF SURUH REVIEW / MINTA ULASAN PELANGGAN (SANGAT PENTING)
// =========================================================================
$autoAskReview = $cfg['auto_ask_review'] ?? true;
$reviewUrl = !empty($cfg['review_url']) ? $cfg['review_url'] : 'https://share.google/VQyiuELggZAzZ8kJD';

// Di grup, prompt pelanggan (harga sewa, jaminan, katalog) TIDAK dipakai:
// agen di grup adalah staf IT yang mengurus bot, bukan CS sewa-menyewa.
// Prompt pengganti disiapkan di sini dan dipasang tepat sebelum pemanggilan AI
// (lihat blok "Ganti prompt untuk grup"), karena setelah baris ini masih ada
// aturan pelanggan lain yang menempel ke $system.
if ($isGroupDilayani) {
    $autoAskReview = false;
    $promptGrup = "Kamu {$agenGrup['nama']}, orang dari tim ISKOM yang biasa ikut nimbrung di grup WhatsApp ini "
        . "({$agenGrup['peran']}). {$agenGrup['gaya']}\n"
        . "Kamu sedang menulis di grup internal tim — bukan sedang melayani calon penyewa.\n\n"
        . "CARA MENULIS (paling penting):\n"
        . "- Tulislah seperti orang yang sedang chat di grup: santai, hangat, luwes, sependek mungkin "
        . "(1-3 kalimat, maksimal 4 baris).\n"
        . "- Jangan berbau bot: jangan pakai pembuka kaku (\"Baik, berdasarkan data sistem\", \"Berikut adalah\", "
        . "\"Silakan\", \"Dengan ini kami sampaikan\"), jangan menyusun jawaban bernomor/berbutir seperti laporan, "
        . "jangan menutup dengan kalimat template.\n"
        . "- JANGAN pernah mengaku sebagai AI, bot, asisten virtual, atau model bahasa. Kamu orang di grup ini.\n"
        . "- Boleh emoji seperlunya (mis. 🙏 😄 👍), boleh bercanda tipis, tapi tetap gampang dipahami dan "
        . "info pentingnya tidak hilang.\n"
        . "- Panggil orangnya seperti panggilan di grup (\"Pak\", \"Kak\", atau namanya) — bukan \"Anda\".\n"
        . "- Ikuti nada pesan yang masuk: kalau bercanda, jawab ringan; kalau kesal karena pelanggan tidak dibalas, "
        . "tanggapi serius dan langsung sebut langkahnya.\n"
        . "- Cerdik: baca dulu konteks percakapan grup dan DATA SISTEM (kalau ada) sebelum menjawab, lalu pakai "
        . "angkanya (jam kejadian, keadaan bot). Kalau datanya tidak ada, bilang apa adanya — jangan mengarang.\n\n"
        . "BIDANGMU: bot WhatsApp dan sistem — misalnya pelanggan tidak dibalas, balasan bot aneh, bot menanyakan "
        . "hal yang sama berulang, foto/pesan pelanggan tidak terbaca, nomor pelanggan yang botnya sedang di-pause "
        . "(mengaktifkan lagi: ketik \"play bot\" di chat pelanggan itu), dan bukti transfer yang menunggu dicek admin.\n"
        . "BUKAN bidangmu: harga sewa, katalog, jaminan, cara menyewa — tolak dengan ramah lalu arahkan ke tim sales/CS.\n"
        . "Pagar yang tetap berlaku: jangan menampilkan kredensial, isi log mentah, atau data pelanggan lain; "
        . "kamu tidak bisa mengubah sistem — jelaskan sebabnya dan langkah berikutnya untuk tim.\n"
        . "Kalau kurang informasi, tanya SATU hal saja (nomor pelanggan / jam kejadian / isi pesannya), jangan "
        . "menginterogasi. Kalau ada DATA SISTEM di bawah, pakai faktanya (jangan ditempel mentah-mentah).";
}

if ($autoAskReview) {
    $system .= "\n\nATURAN AKTIF AJAK ULASAN PELANGGAN (SANGAT PENTING):";
    $system .= "\n- Bot BOLEH mengajak pelanggan memberi ulasan, tapi TIDAK BOLEH memaksa: JANGAN menyebut jumlah bintang berapa pun, JANGAN menjanjikan hadiah/diskon, dan JANGAN mendesak.";
    $system .= "\n- Kapan bot boleh mengajak ulasan? Ketika pelanggan:";
    $system .= "\n  1. DILARANG meminta review hanya karena ucapan terima kasih ('makasih', 'mksh', 'terima kasih', 'thanks'). Ucapan terima kasih BUKAN tanda sewa selesai.
  - SYARAT WAJIB sebelum minta review: pelanggan SUDAH menyewa dan sewa itu sedang berjalan atau sudah selesai (unit sudah diterima/dikembalikan, pembayaran tuntas). Kalau kamu tidak yakin pelanggan sudah menyewa, JANGAN minta review sama sekali — cukup balas dengan ramah.
  - Kalau pelanggan menegur karena dimintai review padahal belum pernah sewa (mis. 'kan saya belum sewa', 'masa suruh review', 'gimana sih'), minta maaf singkat lalu JANGAN mengulang permintaan review pada percakapan itu.";
    $system .= "\n  2. Menyatakan sewa / transaksi selesai, laptop sudah sampai / diterima / dikembalikan ('laptopnya bagus', 'lancar kak', 'unit sudah sampai', 'laptop sudah diterima', 'sudah dikembalikan', 'sewa selesai', 'oke mantap')";
    $system .= "\n  3. Menyampaikan rasa puas atau konfirmasi bahwa urusan sewa telah tuntas";
    $system .= "\n- Cara menjawab:";
    $system .= "\n  a. Balas ucapan pelanggan dengan ramah & santai ('Sama-sama kak! Senang bisa bantu 🙏' / 'Siap, sama-sama kak! 🙏')";
    $system .= "\n  b. LANGSUNG ajak pelanggan memberi ulasan (TANPA menyebut jumlah bintang) dengan menyertakan link: {$reviewUrl}";
    $system .= "\n  c. Contoh GAYA balasan (pendek, santai, seperti orang chat — JANGAN disalin kata-demi-kata, link wajib ikut): 'Siap kak, makasih banyak ya. Kalau sempat, boleh bantu kasih ulasan di link ini kak: {$reviewUrl}'";
    $system .= "\n- Catatan: Jangan mengulang ajakan review jika pada 1 pesan sebelum ini kamu sudah memberikan link review yang sama.";
}

// Aturan jika pelanggan minta testimoni / ulasan orang lain
$system .= "\n\nPENTING: Jika pelanggan meminta testimoni, ulasan, review, atau bukti transaksi pelanggan lain, berikan link ulasan Google resmi kami di: {$reviewUrl}";

// Instruksi lokasi & aturan wajib minta share loc (SANGAT PENTING)
$system .= "\n\nATURAN PENGIRIMAN & SHARE LOKASI (SANGAT PENTING):";
$system .= "\n- ATURAN KERAS: JANGAN PERNAH MENEBAK-NEBAK LOKASI, JARAK, ONGKIR, ATAU BISA/TIDAKNYA PENGIRIMAN jika pelanggan belum share loc (belum mengirim titik lokasi via WhatsApp atau link Google Maps).";
$system .= "\n- Jika pelanggan baru menyebutkan nama daerah, kecamatan, kota, atau patokan secara teks (contoh: 'kebayoran lama dekat pasar', 'di bintaro', 'bisa kirim ke cilandak?', 'posisi saya di pasar minggu'), JANGAN PERNAH MENGIRA-NGIRA JARAK ATAU LANGSUNG MENGAKU BISA/TIDAK.";
$system .= "\n- Bot WAJIB meminta pelanggan untuk kasih ALAMAT LENGKAP (nama jalan, nomor, RT/RW, kecamatan) atau SHARE LOKASI via WhatsApp, agar jarak dan jangkauan pengiriman bisa dicek secara akurat.";
$system .= "\n- Contoh jawaban bot yang benar saat pelanggan sebut daerah/patokan teks: 'Boleh minta tolong share lokasinya lewat WA kak? Biar kami cek jarak dan ketersediaan pengirimannya lebih akurat ya 🙏'";
$system .= "\n- Hanya konfirmasi jarak dan kepastian pengiriman jika pesan sudah berisi data [Lokasi] dengan koordinat Google Maps resmi.";
$system .= "\n- Ketentuan Pengantaran Laptop dari Gang Kumpi, Makasar, Jakarta Timur:";
// Ambang & batas jangkauan dibaca dari menu Biaya Kirim (ci_erp_constants
// type='biaya_kirim') lewat ambangJarakOngkir(); kalau DB tak terbaca, otomatis
// memakai cadangan 20/28/35 + perusahaan 50 km.
$__ambang   = ambangJarakOngkir($pdo);
$__batas    = $__ambang['batas'];
$__rentang  = $__ambang['rentang'];
foreach ($__batas as $__i => $__b) {
    if ($__i === 0) {
        $system .= "\n  • Jarak ≤ " . angkaKm($__b) . " km: Pengantaran tersedia TANPA minimal masa sewa.";
    } elseif ($__i === 1) {
        $system .= "\n  • Jarak " . rentangOngkirTeks($__rentang[$__i] ?? []) . ": Berlaku MINIMAL masa sewa 2 minggu (jika sewa < 2 minggu pengantaran belum bisa dilayani; TAWARKAN ALTERNATIF ambil langsung di toko kami di Gang Kumpi, Makasar, Jakarta Timur — Gratis ongkir).";
    } else {
        $system .= "\n  • Jarak " . rentangOngkirTeks($__rentang[$__i] ?? []) . ": Berlaku MINIMAL masa sewa 1 bulan (jika sewa < 1 bulan pengantaran belum bisa dilayani; TAWARKAN ALTERNATIF ambil langsung di toko kami di Gang Kumpi, Makasar, Jakarta Timur — Gratis ongkir).";
    }
}
$system .= "\n  • Jarak > " . angkaKm($__ambang['maks_pribadi']) . " km: Untuk sewa PRIBADI pengantaran *belum bisa kami layani* karena di luar jangkauan operasional pengantaran kami. Sampaikan permohonan maaf terus terang dan TAWARKAN opsi ambil langsung di toko kami di Gang Kumpi, Makasar, Jakarta Timur (Gratis ongkir/Rp0). JANGAN menjanjikan pengantaran 'dicek/dikonfirmasi/dikoordinasikan ke tim admin' dan jangan mem-pause nomor. Untuk sewa PERUSAHAAN / KANTOR pengantaran masih dilayani sampai " . angkaKm($__ambang['maks_perusahaan']) . " km; untuk jarak yang tarifnya belum ada di daftar [ONGKOS_KIRIM], sampaikan bahwa tarifnya akan dikonfirmasi admin TANPA menyebut angka apa pun.";
$system .= "\n  • JANGAN PERNAH menyebut tarif bernilai 0 / tarif kosong ke pelanggan (tidak boleh menulis 'Rp0'). Baris tarif bernilai 0 berarti belum diisi: cukup sampaikan tarifnya akan dikonfirmasi admin.";
$system .= "\n  • Pembulatan jarak untuk memilih tier: jarak dibulatkan KE BAWAH ke bilangan bulat km lebih dulu (20,9 km dihitung 20 km = tier 1-20 km; 21,0-21,9 km = tier 21-28 km; 35,9 km masih tier 29-35 km; mulai 36 km barulah di luar jangkauan). Angka jarak yang disebut ke pelanggan tetap 1 desimal (mis. 20,9 km).";
$system .= "\n  • Jangan menerapkan syarat minimal masa sewa di luar ketentuan di atas (menu Biaya Kirim yang menentukan, bukan tebakan).";
$system .= "\n  • Biaya pengantaran/ongkir dihitung terpisah dari biaya sewa laptop (mengikuti daftar master [ONGKOS_KIRIM]).";

// Instruksi pembacaan gambar / foto / scan dokumen / spesifikasi laptop
$system .= "\n\nATURAN PEMBACAAN GAMBAR / FOTO / HASIL SCAN DOKUMEN / SPESIFIKASI LAPTOP:";
$system .= "\n- Jika pelanggan mengirim gambar/foto/scan (spesifikasi laptop, foto laptop, foto KTP/SIM dokumen persyaratan sewa, kartu nama, brosur, error di layar laptop, pertanyaan visual, dll.), sistem menyertakan teks hasil pembacaan gambar (OCR/Vision) di dalam pesan pengguna.";
$system .= "\n- Analisis teks yang terbaca dari gambar tersebut dengan teliti, dan jawab kebutuhan pelanggan secara ramah, santun, dan solutif sesuai layanan Istana Komputer:";
$system .= "\n  1. Jika gambar berisi SPESIFIKASI LAPTOP (misal: Core i5/i7, RAM 8GB/16GB, SSD 256GB/512GB, VGA, dsb.), cocokkan dengan rekomendasi unit laptop rental yang relevan dari data katalog inventaris Istana Komputer dan tanyakan durasi sewa yang diinginkan (harian/mingguan/bulanan).";
$system .= "\n  2. Jika gambar berisi DOKUMEN IDENTITAS (KTP/SIM/Ijazah/STNK asli untuk jaminan sewa), konfirmasi dengan ramah bahwa foto identitas atas nama tersebut sudah diterima untuk persyaratan pengajuan sewa laptop di Istana Komputer.";
$system .= "\n  3. Jika gambar berisi PESAN ERROR / KENDALA TEKNIS pada laptop pelanggan, jelaskan arti kendala tersebut secara sederhana dan tawarkan bantuan solusi atau teknisi kami.";

// Instruksi keras: JANGAN sebut nomor telepon admin dalam balasan
$system .= "\n\nATURAN KERAS: JANGAN PERNAH menyebut nomor telepon, nomor WhatsApp, atau nomor kontak apapun dalam balasan kamu. Jangan pernah mengarahkan pelanggan untuk 'hubungi admin di [nomor]'. Jika ada yang perlu ditangani admin, katakan saja 'mohon tunggu, kami sambungkan ke admin ya kak 🙏' tanpa menyebut nomor.";

if (!empty($GLOBALS['_bot_wa_caution_mode'])) {
    $system .= "\n\nPELANGGAN SEDANG DALAM MODE CAUTION:";
    $system .= "\n- Gunakan penjelasan singkat, sederhana, dan berbeda dari jawaban sebelumnya.";
    $system .= "\n- Untuk pertanyaan yang belum dipahami, akui dengan sopan lalu jawab inti pertanyaan; bila masih ambigu, tanyakan satu hal spesifik saja.";
    $system .= "\n- Jika pelanggan masih mempertimbangkan, jangan mendesak, mempromosikan, atau membuat urgensi. Beri ruang dan tawarkan bantuan hanya bila diminta.";
}

// ── Presedensi: janji ADMIN MANUSIA mengalahkan template & knowledge ─────
// Kejadian nyata 13 Okt (628118981778): admin menjawab "boleh kirim ktp kak, saya bantu
// input manual", lalu bot membalas "untuk input data tetap harus lewat form karena
// sistemnya otomatis" — bot membantah rekan sendiri di depan pelanggan.
$system .= "\n\nATURAN WAJIB — MENGHORMATI JANJI ADMIN MANUSIA:";
$system .= "\n- Pesan berawalan [ADMIN ISTANA KOMPUTER] adalah ucapan MANUSIA dari pihak kita, bukan bot. Perlakukan sebagai keputusan resmi yang sudah dijanjikan ke pelanggan.";
$system .= "\n- Bila admin sudah menawarkan/menjanjikan sesuatu (mis. dibantu input data manual, boleh kirim KTP, akan ditelepon, harga/diskon khusus), kamu WAJIB melanjutkan janji itu: jangan menyangkal, jangan membantah, jangan menawarkan cara lain yang berlawanan.";
$system .= "\n- Jangan mengulang aturan yang bertentangan dengan janji admin. Contoh SALAH: admin menawarkan bantu input manual, lalu kamu menulis \"untuk input data tetap harus lewat form\".";
$system .= "\n- Bila ragu, arahkan ke admin (mis. \"ditunggu ya kak, admin kami yang bantu\") daripada menolak permintaan pelanggan.";
$system .= "\n- JANGAN mengaku sebagai admin manusia dan jangan mengarang janji baru atas nama admin; cukup ikuti yang sudah tertulis.";

$system .= "\n\n" . buildDeliveryContext();
logIt("SYSTEM PROMPT: built from ai_knowledge (no hardcode)");

try {
    $history = getHistory($pdo, $phone, 20);
} catch (Exception $e) {
    logIt("ERROR getHistory: ".$e->getMessage());
    $history = array();
}

$hasUserMsg = false;
if (!empty($history)) {
    $lastMsg = end($history);
    if ($lastMsg['role'] === 'user' && $lastMsg['content'] === $text) {
        $hasUserMsg = true;
    }
}
if (!$hasUserMsg) {
    $history[] = array('role' => 'user', 'content' => $text);
}
logIt("History dikirim ke AI: ".count($history)." pesan");

// ── Ganti prompt untuk grup + sisipkan data sistem yang relevan ─────────
// Dilakukan TEPAT sebelum AI dipanggil supaya seluruh aturan pelanggan yang
// menempel di atasnya (harga, jaminan, katalog, review) benar-benar tergantikan.
if ($isGroupDilayani && !empty($promptGrup)) {
    $konteksGrup = '';
    // Kalau pesan menyebut nomor pelanggan, ambil keadaannya supaya agen bisa
    // menjawab dengan fakta, bukan dugaan (mis. "bot nomor ini di-pause admin").
    if (preg_match_all('/\b(?:62|0)8\d{7,13}\b/', (string) $text, $m)) {
        $nomorCari = [];
        foreach (array_unique($m[0]) as $n) {
            $n = preg_replace('/\D/', '', $n);
            if (strlen($n) >= 9) $nomorCari[] = $n;
        }
        foreach (array_slice($nomorCari, 0, 2) as $n) {
            $konteksGrup .= "\n- Nomor {$n}:";
            try {
                $sufiks = substr($n, -9);
                $stPause = $pdo->prepare("SELECT paused_by, status, created_at FROM bot_paused_phones WHERE phone LIKE ? ORDER BY id DESC LIMIT 1");
                $stPause->execute(['%' . $sufiks]);
                if ($rowPause = $stPause->fetch(PDO::FETCH_ASSOC)) {
                    $konteksGrup .= " keadaan bot: {$rowPause['status']} (diatur oleh {$rowPause['paused_by']}, sejak {$rowPause['created_at']} WIB)";
                } else {
                    $konteksGrup .= " tidak ada catatan jeda bot (bot aktif)";
                }
                $stRiw = $pdo->prepare("SELECT role, content, created_at FROM bot_wa_history WHERE phone LIKE ? ORDER BY id DESC LIMIT 6");
                $stRiw->execute(['%' . $sufiks]);
                $riwayatGrup = array_reverse($stRiw->fetchAll(PDO::FETCH_ASSOC));
                if ($riwayatGrup) {
                    $konteksGrup .= "\n  pesan terakhir:";
                    foreach ($riwayatGrup as $r) {
                        // bot_wa_history memakai UTC; tampilkan sebagai jam WIB
                        $jam = gmdate('H:i', strtotime((string) $r['created_at']) + 7 * 3600);
                        $siapa = ($r['role'] === 'user') ? 'pelanggan'
                               : (($r['role'] === 'admin') ? 'ADMIN (manusia)' : 'bot');
                        $konteksGrup .= "\n   {$jam} WIB {$siapa}: " . mb_substr((string) $r['content'], 0, 120);
                    }
                }
            } catch (\Throwable $e) {
                $konteksGrup .= " (gagal membaca data sistem: " . $e->getMessage() . ")";
            }
        }
    }
    $system = $promptGrup;
    if ($konteksGrup !== '') {
        $system .= "\n\nDATA SISTEM (fakta terbaru dari database, pakai bila relevan):" . $konteksGrup;
    }
    logIt("GRUP AGEN: prompt diganti ke gaya staf IT (" . strlen($system) . " karakter, data sistem: "
        . ($konteksGrup !== '' ? 'ada' : 'tidak ada') . ")");
}

$reply = callAI($endpoint, $apiKey, $model, $system, $history);

// ── Filter paksa: ganti semua link/nama foxgeen ──────────────────────────────
if ($reply) {
    // ── Penanda "stop bot karena emosi" ─────────────────────────────────────
    // Dulu AI diminta menulis [STOP_BOT_EMOSI] di akhir balasan, TETAPI penanda itu
    // ikut terkirim ke pelanggan (bukti: bot_wa_history id 13416 & 13519) karena tidak
    // ada kode yang membacanya. Sekarang penandanya "#" (lihat knowledge "Penanganan
    // Emosi Pelanggan"): dibaca sebagai isyarat alih-ke-admin, lalu DIBUANG dari teks
    // yang dikirim supaya pelanggan tidak melihat penanda apa pun.
    $penandaStopEmosi = (bool) preg_match('/\[\s*STOP_BOT_EMOSI\s*\]|#\s*$/u', (string) $reply);

    $reply = str_ireplace(['foxgeen.com/HRIS', 'foxgeen.com', 'foxgeen'], 
                          ['istanakomputer.com/HRIS/rental-public', 'istanakomputer.com/HRIS/rental-public', 'Istana Komputer'], 
                          $reply);
    $reply = preg_replace('/https?:\/\/[^\s]*foxgeen[^\s]*/i', 'https://istanakomputer.com/HRIS/rental-public', $reply);
    // Tangkap semua variasi "login/daftar ... Google"
    $reply = preg_replace('/(silakan?\s+)?(login|daftar)[^.]*?akun\s+Google[^.]*\./i', 'Silakan isi form di https://istanakomputer.com/HRIS/rental-public ya kak.', $reply);
    $reply = preg_replace('/pakai\s+akun\s+Google[^.]*\./i', '', $reply);
    $reply = preg_replace('/login\s+(dulu\s+)?di\s+https?:\/\/[^\s]+\s+pakai\s+akun\s+Google\s+ya\.?/i', 'Isi form di https://istanakomputer.com/HRIS/rental-public ya kak.', $reply);
    // Tangkap pola "login dulu di [link]"
    $reply = preg_replace('/silakan\s+login\s+dulu\s+di\s+https?:\/\/[^\s]+/i', 'Silakan isi form di https://istanakomputer.com/HRIS/rental-public', $reply);
    // Tangkap pola "cek data ... login ... rental-public"
    $reply = preg_replace('/untuk\s+cek\s+data[^.]*login[^.]*\./i', 'Data sudah kami terima kak, admin akan segera konfirmasi via WA.', $reply);
    // Ganti semua sisa kata "login" yang tidak relevan
    $reply = preg_replace('/\blogin\b(?!\s+ke\s+dalam|\s+berhasil)/i', 'isi form', $reply);

    // ── Filter paksa: Hapus / Cegah NPWP sebagai jaminan ──
    if (preg_match('/\bNPWP\b/i', $reply)) {
        if (preg_match('/(?:KTP\s+dan\s+NPWP|NPWP\s+dan\s+KTP|KTP\s+sama\s+NPWP|NPWP\s+sama\s+KTP)/i', $reply)) {
            $reply = preg_replace(
                '/(?:KTP\s+dan\s+NPWP|NPWP\s+dan\s+KTP|KTP\s+sama\s+NPWP|NPWP\s+sama\s+KTP)/i',
                'KTP dan 1 dokumen lain (seperti STNK, BPKB, Ijazah, atau Akte Lahir)',
                $reply
            );
        }
        if (preg_match('/NPWP\s+(?:bisa|dapat|diterima|berlaku|boleh)\s*(?:dipakai|digunakan|diserahkan)?/i', $reply)) {
            $reply = preg_replace(
                '/NPWP\s+(?:bisa|dapat|diterima|berlaku|boleh)\s*(?:dipakai|digunakan|diserahkan)?/i',
                'NPWP tidak bisa digunakan sebagai jaminan ya kak (dokumen jaminan yang valid antara lain KTP, STNK, BPKB, Ijazah, atau Akte Lahir)',
                $reply
            );
        }
    }

    // ── Filter paksa: jangan sebut nomor telepon atau "hubungi admin di [nomor]" ──
    // Hapus semua nomor telepon yang mungkin disebut AI
    $reply = preg_replace(
        '/(?:hubungi|chat|contact|wa|whatsapp|telpon|call|telepon|kontak)?\s*(?:admin|kami|cs)?\s*(?:di|ke|via|at)?\s*(?:\*{0,2})(\+?62|0)8[0-9][0-9]{7,10}(?:\*{0,2})/i',
        '',
        $reply
    );
    // Hapus pola "hubungi admin di [nomor]" / "di nomor [nomor]"
    $reply = preg_replace(
        '/(?:hubungi|chat|kontak)\s+(?:admin|kami)(?:\s+di\s+nomor)?\s+(?:\*{0,2})(\+?62|0)8[0-9][0-9]{6,10}(?:\*{0,2})/i',
        'mohon tunggu, kami sambungkan ke admin ya kak 🙏',
        $reply
    );
    // Ganti kalimat "silakan hubungi admin kami di ..." atau "langsung hubungi admin di ..."
    $reply = preg_replace(
        '/(?:silakan\s+|boleh\s+|langsung\s+|bisa\s+)?(?:hubungi|chat|kontak|contact)\s+(?:admin(?:\s+kami)?|kami)(?:[^.\n]*?(?:\+?62|0)8[0-9][0-9]{6,10}[^.\n]*?)(?=[.\n!?]|$)/i',
        'mohon tunggu, kami sambungkan ke admin ya kak 🙏',
        $reply
    );
    // Arahan Owner 13 Nov 2026: kalau pelanggan bertanya langsung apakah ini bot/AI,
    // jawab JUJUR sebagai asisten AI + tawarkan admin manusia. Deterministik supaya
    // tidak bergantung pada model bahasa.
    $tanyaBot = (bool) preg_match('/(chatbot|robot|\bbot\b|asisten\s*ai|mesin\s*otomatis)/iu', (string) $text)
             && (bool) preg_match('/(\?|\bya\b|kah\b|bukan|apa|serius|bener)/iu', (string) $text);
    if ($tanyaBot) {
        $reply = "Hehe iya kak, saya asisten AI-nya Istana Komputer \xf0\x9f\x99\x8f bisa langsung bantu proses sewanya. Kalau mau ngobrol sama admin manusia juga boleh, nanti saya sambungkan ya.";
        logIt("HONEST-BOT: pelanggan tanya apakah ini bot -> dijawab jujur (asisten AI)");
    }

    // Buang penanda stop-emosi supaya tidak pernah terlihat pelanggan
    $reply = preg_replace('/\[\s*STOP_BOT_EMOSI\s*\]/iu', '', (string) $reply);
    if ($penandaStopEmosi) {
        $reply = preg_replace('/#\s*$/u', '', rtrim((string) $reply));
        logIt("PENANDA STOP EMOSI: penanda dibaca sebagai isyarat alih-ke-admin dan dibuang dari balasan pelanggan");
    }
    // Bersihkan spasi berlebih akibat penghapusan
    $reply = preg_replace('/\s{2,}/', ' ', trim($reply));
    $reply = preg_replace('/\n{3,}/', "\n\n", $reply);
    logIt("FILTER: nomor telepon dan hubungi-admin sudah difilter dari reply AI");
}

logIt("Reply: ".substr($reply, 0, 100));

// ── PENJAGA "JANGAN TANYA LOKASI DUA KALI" ──────────────────────────────────
// Pelanggan yang sudah pernah membagikan lokasi tidak boleh diminta alamat lagi:
// itu membuat percakapan berputar dan calon pembeli kabur. Perintah Owner
// 6 Nov 2026 ("harus cek dulu udah ada share lokasi ngga").
try {
    $sudahAdaLokasi = false;
    $polaLokasi = '/(share|kirim|bagikan|info|minta|sebutkan).{0,25}(lokasi|alamat|domisili)|alamat lengkap|domisili kakak|daerah mana|lokasi kakak di/i';
    if (!empty($phone) && preg_match($polaLokasi, (string) $reply)) {
        $cekLok = $pdo->prepare("SELECT content FROM bot_wa_history WHERE phone = ? ORDER BY id DESC LIMIT 30");
        $cekLok->execute([$phone]);
        foreach ($cekLok->fetchAll(\PDO::FETCH_COLUMN) as $isiLama) {
            if (stripos((string) $isiLama, '[Lokasi:') !== false
                || stripos((string) $isiLama, 'Koordinat:') !== false
                || preg_match('/##\s*-?\d+\.\d+#/', (string) $isiLama)) {
                $sudahAdaLokasi = true;
                break;
            }
        }
    }
    if ($sudahAdaLokasi) {
        $potong = preg_split('/(?<=[.?!])\s+/u', (string) $reply);
        $sisa = array();
        foreach ($potong as $kalimat) {
            if (!preg_match($polaLokasi, $kalimat)) {
                $sisa[] = $kalimat;
            }
        }
        $replyBaru = trim(implode(' ', $sisa));
        if (mb_strlen($replyBaru) < 20) {
            $replyBaru = 'Siap kak 🙏';
        }
        $reply = $replyBaru . "\n\nLokasi kakak sudah kami catat ya, tidak perlu kirim ulang 🙏";
        logIt('GUARD LOKASI: permintaan alamat dihapus (pelanggan sudah share lokasi sebelumnya)');
    }
} catch (\Throwable $e) {
    logIt('GUARD LOKASI error: ' . $e->getMessage());
}

// ── "Kami sambungkan ke admin" harus BENAR-BENAR sampai ke admin ────────
// Kejadian nyata (11 Okt 19:56 WIB): bot menulis "sambungkan ke admin" tiga
// kali, pelanggan menulis "mana admin" dua kali, dan TIDAK ADA admin yang
// diberi tahu — pelanggan akhirnya menunggu tanpa jawaban. Sekarang setiap
// kalimat alih-ke-admin mengirim notifikasi (beserta 8 pesan terakhir) dan
// mem-pause bot untuk nomor itu, supaya tidak menumpuk salah.
if ($reply && !$isGroupDilayani && ($penandaStopEmosi || preg_match('/(sambungkan|alihkan|teruskan)\s+ke\s+admin|mohon tunggu, kami sambungkan|admin kami akan segera|diambil alih/i', $reply))) {
    $nowHandoff = date('Y-m-d H:i:s');
    $stmtHandoff = $pdo->prepare("SELECT updated_at FROM bot_paused_phones WHERE phone = ? AND paused_by = 'handoff'");
    $stmtHandoff->execute([$phone]);
    $terakhirHandoff = $stmtHandoff->fetchColumn();
    // Perintah Owner 13 Okt 2026: "ngga usah ada ini" — notifikasi WA alih-ke-admin
    // DIMATIKAN. Blok pengirimannya sengaja TIDAK dihapus: dulu dipasang karena ada
    // pelanggan menunggu tanpa satu pun admin tahu (11 Okt 19:56). Hidupkan lagi cukup
    // dengan mengubah nilai di bawah menjadi true.
    $KABARI_ADMIN_SAAT_HANDOFF = false;
    $perluKabar = $KABARI_ADMIN_SAAT_HANDOFF;
    if ($perluKabar && $terakhirHandoff) {
        $selisihMenit = (time() - strtotime((string) $terakhirHandoff)) / 60;
        $perluKabar = $selisihMenit > 30; // cukup sekali per 30 menit per nomor
    }
    if (!$KABARI_ADMIN_SAAT_HANDOFF) {
        logIt("ALIH KE ADMIN: notifikasi WA dimatikan (perintah Owner) — bot tetap dijeda 15 menit untuk $phone");
    }

    if ($perluKabar) {
        $riwayatSingkat = [];
        try {
            $stmtRiwayat = $pdo->prepare("SELECT role, content FROM bot_wa_history WHERE phone = ? ORDER BY id DESC LIMIT 8");
            $stmtRiwayat->execute([$phone]);
            foreach (array_reverse($stmtRiwayat->fetchAll(PDO::FETCH_ASSOC)) as $hRow) {
                $riwayatSingkat[] = ($hRow['role'] === 'user' ? '👤 ' : '🤖 ') . mb_substr((string) $hRow['content'], 0, 140);
            }
        } catch (\Throwable $e) {
            logIt("HANDOFF: riwayat gagal dibaca: " . $e->getMessage());
        }
        $notifHandoff = "🚨 *Pelanggan minta ADMIN — bot mengalihkan*\n\nNomor: wa.me/{$phone}\nPesan terakhir: \"" . mb_substr((string) $text, 0, 180) . "\"\n\n*8 pesan terakhir:*\n" . implode("\n", $riwayatSingkat) . "\n\nSaya pause bot 15 menit untuk nomor ini supaya tidak menambah salah. Setelah ditangani, ketik *play bot* di chat itu untuk mengaktifkan bot lagi.";
        foreach ($ADMIN_PHONES as $adminPhoneHandoff) {
            sendWA($adminPhoneHandoff, $notifHandoff, $token, $url);
        }
        // Grup tim juga menerima pesan yang sama, supaya penanganan tidak
        // bergantung pada satu orang yang kebetulan membuka WA.
        sendWA(GRUP_TIM_ISKOM_JID, $notifHandoff, $token, $url);
        logIt("ALIH KE ADMIN: notifikasi + riwayat dikirim ke admin ($phone) dan ke grup tim");
    } elseif ($KABARI_ADMIN_SAAT_HANDOFF) {
        logIt("ALIH KE ADMIN: sudah dikabari kurang dari 30 menit lalu, tidak diulang ($phone)");
    }

    $pdo->prepare("INSERT INTO bot_paused_phones (phone, paused_by, status, created_at, updated_at) VALUES (?, 'handoff', 'paused', ?, ?) ON DUPLICATE KEY UPDATE paused_by='handoff', status='paused', created_at=VALUES(created_at), updated_at=VALUES(updated_at)")
        ->execute([$phone, $nowHandoff, $nowHandoff]);
}

// ── Jaminan PETA pada jawaban alamat/lokasi (keluhan pemilik 14 Okt 2026: balasan
//    alamat tidak memuat peta). Ditempelkan KODE, bukan diserahkan ke AI, supaya
//    pelanggan yang minta alamat/lokasi selalu menerima peta yang bisa diklik.
if ($reply && !$isGroupDilayani) {
    $replySebelumLampiranPeta = $reply;
    $reply = waLampiranAlamatPeta((string) $text, (string) $reply);
    if ($reply !== $replySebelumLampiranPeta) {
        logIt("ALAMAT/PETA: alamat + tautan peta ditempelkan ke balasan ($phone)");
    }
}

if ($reply) {
    // Link form ditempel sekali per percakapan begitu lokasi pelanggan sudah jelas.
    $reply = tempelLinkFormOtomatis($reply, (string) $phone, $pdo);
    sendWA($phone, $reply, $token, $url);
    saveHistory($pdo, $phone, 'assistant', $reply);
} else {
    // ── AI gagal total (semua retry gagal) — JANGAN biarkan customer diem-in ──
    logIt("AI GAGAL TOTAL untuk $phone setelah semua retry — kirim fallback message");
    // Kalimat fallback divariasikan (Owner 11 Des 2026): satu kalimat "sistem kami
    // kendala teknis" untuk semua orang justru terasa seperti mesin. Tetap jujur,
    // singkat, dan tidak menjanjikan apa pun yang belum pasti.
    $fallbackMsg = BalasanManusia::pilih([
        "Waduh maaf banget kak, di sini lagi ada gangguan sebentar. Coba chat lagi 1–2 menit ya, nanti langsung aku bantu.",
        "Maaf ya kak, koneksi di tempat kami lagi kurang lancar. Boleh chat lagi sebentar lagi? Nanti aku balas langsung.",
        "Maaf kak, aku tadi belum sempat baca baik-baik karena ada gangguan. Coba kirim lagi pesannya sebentar ya, langsung aku bantu.",
    ]);
    sendWA($phone, $fallbackMsg, $token, $url);
    saveHistory($pdo, $phone, 'assistant', $fallbackMsg);

    // Notifikasi admin kalau AI gagal, biar ketauan kalau providernya lagi bermasalah
    $adminFailNotif = "⚠️ *AI GAGAL MERESPON*\n\nCustomer: wa.me/{$phone}\nProvider aktif: {$prov}\n\nCustomer sudah dikirim pesan fallback otomatis. Cek log bot/wa_debug.log untuk detail errornya (biasanya rate limit / timeout API).";
    foreach ($ADMIN_PHONES as $adminPhoneFail) {
        sendWA($adminPhoneFail, $adminFailNotif, $token, $url);
    }
}

logIt("DONE");
if (!headers_sent()) {
    http_response_code(200);
}
echo 'OK';
    }

}

// ======= GLOBAL VARIABLES & CONSTANTS FOR BOT =======

if (!defined('LOG_FILE')) {
    define('LOG_FILE', FCPATH . '../../bot/wa_debug.log');
}
if (!defined('WEBHOOK_SECRET')) {
    define('WEBHOOK_SECRET', 'hris2024bot');
}
if (!defined('CONFIG_FILE')) {
    define('CONFIG_FILE', FCPATH . '../../bot/bot_config.json');
}
// Antrean berkas untuk balasan yang GAGAL terkirim (keputusan Owner 14 Okt 2026:
// pesan pelanggan tidak boleh hilang diam-diam). Satu baris JSON per kegagalan.
if (!defined('ANTREAN_GAGAL_FILE')) {
    define('ANTREAN_GAGAL_FILE', FCPATH . '../../bot/wa_gagal_antrean.jsonl');
}
// ===== PEMUTUS FITUR: KATALOG GAMBAR (kirim berkas gambar katalog ke pelanggan) =====
// Keputusan Owner 14 Okt 2026: fitur DIMATIKAN (beban mesin + tidak wajib).
// Default MATI. Kode pengirim (sendWAGambar) TIDAK dihapus — cukup ubah nilai
// di bawah menjadi true lalu deploy untuk menghidupkan kembali. Fungsi kirim
// gambar biasa (sendWAGambar) dan balasan teks katalog tetap berfungsi.
if (!defined('KATALOG_GAMBAR_AKTIF')) {
    define('KATALOG_GAMBAR_AKTIF', false);
}
$ADMIN_PHONES = array('6281210846420');
$EXPENSE_PHONES = array();

// ======= REDEFINED DB CONNECTION =======

// ── Nilai yang HARUS selalu tersedia di fungsi mana pun ─────────────────
// Sebab nyata 13 Okt 2026: fungsi `grupTimWa()` tertinggal di dalam blok bersyarat,
// sehingga pemanggilnya (sendWA(), fungsi tingkat atas) kena "Call to undefined
// function App\Controllers\Erp\grupTimWa()" -> webhook membalas HTTP 500 dan pesan
// pelanggan HILANG tanpa balasan. 26x hari ini (termasuk jalur "minta admin" 19:30 & 19:57).
// Obatnya: nilai disimpan sebagai konstanta berkas (compile-time, selalu ada) dan
// diakses lewat fungsi tingkat atas di bawah ini — tidak lagi bergantung urutan eksekusi.
const GRUP_TIM_ISKOM_JID = '120363407269753786';

// Daftar agen per grup WA. Grup yang tidak terdaftar HARUS tetap diabaikan supaya
// grup keluarga/vendor tidak ikut dibalas.
const AGEN_GRUP_WA = [
    '120363416419584492' => [
        'nama'  => 'Bagas',
        'peran' => 'Asisten CS di grup ISTANA KOMPUTER',
        'gaya'  => 'Perkenalkan diri sebagai Bagas, anggota tim yang membantu di grup ini.',
    ],
];

function agenGrupWaDaftar(string $chatId): array
{
    $bersih = preg_replace('/@.*$/', '', $chatId);
    return AGEN_GRUP_WA[$bersih] ?? [];
}

function connectDB() {
    $db = \Config\Database::connect();
    $host = $db->hostname;
    $username = $db->username;
    $password = $db->password;
    $database = $db->database;
    // Percobaan ulang: MySQL Hostinger membatasi max_user_connections (75) dan
    // sesekali menolak sambungan baru. Tanpa ulangan, webhook membalas HTTP 500
    // "Database connection failed" dan pesan pelanggan hilang tanpa balasan
    // (11 kejadian pada 25 Nov 2026: 01:42, 06:07, 06:11, 08:44).
    $usaha = 0;
    while (true) {
        try {
            return new PDO(
                "mysql:host={$host};dbname={$database};charset=utf8mb4",
                $username, $password,
                array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION)
            );
        } catch (\PDOException $e) {
            $usaha++;
            if ($usaha >= 5) {
                throw $e;
            }
            logIt("CONNECTDB RETRY {$usaha}: " . $e->getMessage());
            usleep(400000 * $usaha);
        }
    }
}

function ensureBotConversationStateTable(PDO $pdo) {
    WhatsAppConversationState::ensureSchema($pdo);
}

/**
 * Pastikan PDO bot masih hidup; kalau sudah diputus server, bangun ulang.
 *
 * Sebab nyata 7 Nov 2026 14:05 (pelanggan 6282118887584): MySQL Hostinger
 * memutus koneksi menganggur ("MySQL server has gone away", 2006) selama
 * panggilan AI. Verifikasi state di sendWA() lalu melempar galat, bot
 * fail-closed dan balasan yang SUDAH disusun tidak pernah terkirim —
 * pelanggan menunggu tanpa jawaban. Sejak itu koneksi di-ping/dibangun ulang
 * sebelum gerbang verifikasi, bukan langsung menyerah.
 */
function pdoBotSegar(?PDO $pdo = null, bool $paksa = false): ?PDO
{
    if (!$paksa && $pdo instanceof PDO) {
        try {
            $pdo->query('SELECT 1');
            return $pdo;
        } catch (\Throwable $e) {
            logIt('PDO ping gagal (' . $e->getMessage() . ') -> sambung ulang');
        }
    }
    try {
        $baru = connectDB();
        $GLOBALS['_bot_wa_pdo'] = $baru;
        logIt('PDO disambung ulang untuk jalur kirim');
        return $baru;
    } catch (\Throwable $e) {
        logIt('PDO sambung ulang GAGAL: ' . $e->getMessage());
        return null;
    }
}

function getBotConversationState(PDO $pdo, string $phone): array {
    return WhatsAppConversationState::get($pdo, $phone);
}

function transitionBotConversation(
    PDO $pdo,
    string $phone,
    string $nextState,
    string $emotion,
    float $confidence,
    string $reason,
    $messageId = null,
    bool $reserveApology = false,
    bool $force = false
): array {
    return WhatsAppConversationState::transition($pdo, $phone, $nextState, $emotion, $confidence, $reason, $messageId, $reserveApology, $force);
}

// ======= HELPER FUNCTIONS FOR BOT =======
function botLoadConfig() {
    $cfg = [];
    if (file_exists(CONFIG_FILE)) {
        $decoded = json_decode(file_get_contents(CONFIG_FILE), true);
        if (is_array($decoded)) {
            $cfg = $decoded;
        }
    }
    // Jika provider belum ada atau Gemini API key kosong di file fisik, sinkronkan dari database ci_bot_wa_config
    if (empty($cfg['providers']['gemini']['api_key']) || empty($cfg['provider']) || empty($cfg['providers']['ninerouter'])) {
        try {
            $db = \Config\Database::connect();
            $row = $db->table('ci_bot_wa_config')->orderBy('id', 'ASC')->get()->getFirstRow('array');
            if ($row && !empty($row['config_json'])) {
                $dbCfg = json_decode($row['config_json'], true);
                if (is_array($dbCfg)) {
                    $cfg = array_replace_recursive($dbCfg, $cfg);
                }
            }
        } catch (\Throwable $e) {
            // Abaikan error koneksi database
        }
    }
    // Bila setelan lama masih menunjuk Wablas (layanan sudah dihentikan), arahkan
    // ke gateway WhatsApp sendiri supaya balasan bot tidak mati.
    if (is_array($cfg) && isset($cfg['wablas_url'])) {
        $cfg['wablas_url'] = waGatewayBaseUrl($cfg['wablas_url']);
    }
    if (!$cfg) return array('bot_active' => true);
    // Default aktif jika key bot_active belum ada di config
    if (!isset($cfg['bot_active'])) $cfg['bot_active'] = true;
    return $cfg;
}

function botSaveConfig($cfg) {
    file_put_contents(CONFIG_FILE, json_encode($cfg, JSON_PRETTY_PRINT));
}

function logIt($msg) {
    file_put_contents(LOG_FILE, date('Y-m-d H:i:s')." | $msg\n", FILE_APPEND);
}

/**
 * SATU-SATUNYA jalur "pesan pengantaran/jadwal WAJIB ke admin" (perintah Owner
 * 15 Okt 2026). Dipanggil DUA gerbang di webhook — gerbang DINI (sebelum blok
 * alamat/geocode, hanya niat jadwal) dan gerbang AKHIR (sebelum AI) — supaya
 * kata-kata bot, isi antrean, jeda bot, dan eskalasi grupnya persis sama dan
 * tidak pernah lepas sinkron.
 *
 * Urutannya sengaja: balas pelanggan dulu → catat antrean aplikasi staff →
 * baca riwayat kabar grup → jeda bot → kabari grup internal (maks 1 pesan /
 * 30 menit per nomor). Notifikasi WA ke nomor admin TIDAK diubah di sini —
 * setelan $KABARI_ADMIN_SAAT_HANDOFF tetap seperti sekarang.
 *
 * Fungsi ini SELALU mengakhiri request (HTTP 200 + exit), persis seperti
 * gerbang lama yang digantikannya.
 *
 * @param string $gerbang 'dini' | 'akhir' — hanya untuk jejak di log bot.
 */
function alihkanPengantaranKeAdmin(
    PDO $pdo,
    string $phone,
    string $text,
    string $sebab,
    ?string $nama,
    string $token,
    string $url,
    string $gerbang = 'akhir'
): void {
    $replyAntar = BotHandoffAntrean::balasanPengantaran();

    sendWA($phone, $replyAntar, $token, $url);
    saveHistory($pdo, $phone, 'user', $text);
    saveHistory($pdo, $phone, 'assistant', $replyAntar);

    // 1) Masuk antrean aplikasi staff: "ada pesan yang harus dibalas".
    $idAntreanAntar = 0;
    try {
        $idAntreanAntar = BotHandoffAntrean::catat(
            $pdo,
            $phone,
            $text,
            BotHandoffAntrean::JENIS_PENGANTARAN,
            $nama
        );
    } catch (\Throwable $e) {
        logIt("PENGANTARAN KE ADMIN: gagal mencatat antrean: " . $e->getMessage());
    }

    // 2) Kabar grup internal dibaca DULU (sebelum baris jeda diperbarui) untuk
    //    membatasi 1 pesan / 30 menit per nomor; antrean aplikasi tetap
    //    diperbarui setiap pesan tanpa membanjiri grup.
    $kabarAntarTerakhir = '';
    try {
        $stmtKabarAntar = $pdo->prepare("SELECT updated_at FROM bot_paused_phones WHERE phone = ? AND paused_by = 'handoff'");
        $stmtKabarAntar->execute([$phone]);
        $kabarAntarTerakhir = (string) $stmtKabarAntar->fetchColumn();
    } catch (\Throwable $e) {
        logIt("PENGANTARAN KE ADMIN: gagal membaca riwayat kabar: " . $e->getMessage());
    }

    // 3) Bot dijeda seperti jalur handoff yang sudah ada (bukan notifikasi WA
    //    ke admin — setelan $KABARI_ADMIN_SAAT_HANDOFF tidak diubah di sini).
    $nowAntar = date('Y-m-d H:i:s');
    $pdo->prepare("INSERT INTO bot_paused_phones (phone, paused_by, status, created_at, updated_at) VALUES (?, 'handoff', 'paused', ?, ?) ON DUPLICATE KEY UPDATE paused_by='handoff', status='paused', created_at=VALUES(created_at), updated_at=VALUES(updated_at)")
        ->execute([$phone, $nowAntar, $nowAntar]);

    // 4) Eskalasi grup internal yang SUDAH ada tetap jalan.
    $perluKabarAntar = $kabarAntarTerakhir === ''
        || (time() - (int) strtotime($kabarAntarTerakhir)) >= 1800;
    if ($perluKabarAntar) {
        sendWA(
            GRUP_TIM_ISKOM_JID,
            "🚚 *Pesan pengantaran/jadwal — butuh admin*\n\n"
            . "Nomor: wa.me/{$phone}\n"
            . "Sebab: {$sebab}\n"
            . "Pesan: \"" . mb_substr($text, 0, 180) . "\"\n\n"
            . "Antrean aplikasi: id #{$idAntreanAntar} — menu *Rent Plan* → notifikasi \"ada pesan yang harus dibalas\".\n"
            . "Bot saya jeda dulu untuk nomor ini; setelah selesai ketik *play bot* di chat pelanggan tsb.",
            $token,
            $url
        );
    }

    logIt("PENGANTARAN KE ADMIN ({$gerbang}): phone=$phone sebab='{$sebab}' antrean="
        . ($idAntreanAntar > 0 ? "#{$idAntreanAntar}" : 'GAGAL DICATAT')
        . " kabar_grup=" . ($perluKabarAntar ? 'kirim' : 'tidak (baru dikabari <30 menit)'));

    http_response_code(200); exit('OK');
}

/**
 * Singgahan kecil berbasis berkas untuk hasil pencarian yang MAHAL dan hasilnya
 * tidak berubah menurut waktu: jarak rute berkendara (OSRM) dan geocode alamat.
 *
 * Sebab: jalur balasan menunggu setiap panggilan jaringan secara bergantian.
 * Terbukti dari log debug 14 Okt 2026 — koordinat yang sama diukur dua kali
 * dalam satu permintaan (12:54:03 & 12:54:04, 13:28:29 & 13:28:30, 13:37:33 &
 * 13:37:34), dan alamat "Jl. Irigasi … Bekasi Sel." di-geocode dua kali
 * (13:26:57 selama 10 s dan 15:08:15 selama 12 s). Geocode sendiri memakan
 * median 18 detik dari 7 kejadian dalam 24 jam.
 *
 * Aman: seluruh fungsi dibungkus try/catch dan gagal secara diam-diam — kalau
 * folder tidak bisa ditulisi, perilaku kembali seperti sebelum ada singgahan.
 */
function botCacheDir() {
    $dir = (defined('WRITEPATH') ? WRITEPATH : (FCPATH . '../writable/')) . 'cache/bot-wa/';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    return $dir;
}

function botCacheAmbil($kunci, $ttl) {
    try {
        $berkas = botCacheDir() . preg_replace('/[^A-Za-z0-9._-]/', '', (string) $kunci) . '.json';
        if (!is_file($berkas)) {
            return null;
        }
        if (filemtime($berkas) + (int) $ttl < time()) {
            @unlink($berkas);
            return null;
        }
        $isi = @file_get_contents($berkas);
        if ($isi === false || $isi === '') {
            return null;
        }
        $data = json_decode($isi, true);
        return (is_array($data) && array_key_exists('v', $data)) ? $data['v'] : null;
    } catch (\Throwable $e) {
        return null;
    }
}

function botCacheSimpan($kunci, $nilai, $ttl) {
    try {
        $berkas = botCacheDir() . preg_replace('/[^A-Za-z0-9._-]/', '', (string) $kunci) . '.json';
        @file_put_contents($berkas, json_encode(array('v' => $nilai, 't' => time())), LOCK_EX);
    } catch (\Throwable $e) {
        // diam: singgahan tidak boleh menggagalkan balasan
    }
}

function normalizePhone($p) {
    $p = preg_replace('/\D/', '', $p);
    if (substr($p, 0, 1) === '0') $p = '62'.substr($p, 1);
    return $p;
}

/**
 * Alamat pengiriman WhatsApp yang benar-benar dipakai.
 *
 * Setelan lama menyimpan alamat Wablas (layanan yang sudah dihentikan), dan
 * alamat itu tersebar di puluhan tempat. Supaya tidak perlu menyunting banyak
 * berkas, di sini saja: bila setelan masih menunjuk Wablas, pakai gateway
 * WhatsApp milik sendiri yang disimpan di tabel ci_agent_settings.
 *
 * Kalau setelan sudah dipindah manual (bukan Wablas), setelan itu yang dipakai
 * — jadi fungsi ini tidak pernah "melawan" pilihan Owner.
 */
function waGatewayBaseUrl($urlTerkonfigurasi) {
    $url = trim((string) $urlTerkonfigurasi);
    if ($url === '' || stripos($url, 'wablas.com') === false) {
        return $url;
    }
    try {
        $db  = \Config\Database::connect();
        $row = $db->query(
            "SELECT setting_value FROM ci_agent_settings WHERE setting_key = 'wa_gateway_url' LIMIT 1"
        )->getRowArray();
        if (!empty($row['setting_value'])) {
            return rtrim(trim($row['setting_value']), '/');
        }
    } catch (\Throwable $e) {
        logIt('WA GATEWAY: gagal membaca wa_gateway_url — ' . $e->getMessage());
    }
    return $url;   // gagal membaca -> pakai setelan apa adanya (perilaku lama)
}

function isCrmOrBroadcastRecipient($pdo, string $phone): bool {
    if (empty($phone)) return false;
    $clean = preg_replace('/\D/', '', $phone);
    if (strlen($clean) < 7) return false;

    // PENGECUALIAN NOMOR INTERNAL/OWNER & NOMOR UJI TESTER (5-6 Nov 2026):
    // 1) nomor pribadi Owner pernah dipakai untuk uji broadcast & follow-up.
    // 2) nomor dummy tester awalan 6200000000... / 00000000... untuk probe & regresi.
    if (strpos($clean, '6200000000') === 0 || strpos($clean, '00000000') === 0) {
        return false;
    }
    $pengecualian = array('95384314416');   // 0895-3843-14416 (Owner)
    foreach ($pengecualian as $bebas) {
        if (substr($clean, -strlen($bebas)) === $bebas) {
            return false;
        }
    }
    $len = strlen($clean);
    $matchDigits = ($len >= 9) ? substr($clean, -9) : substr($clean, -7);
    $tail = '%' . $matchDigits;

    if (!$pdo instanceof PDO) {
        try {
            $pdo = connectDB();
        } catch (\Throwable $e) {
            return false;
        }
    }

    try {
        $sql = "
            (SELECT lead_id AS id FROM ci_crm_leads WHERE REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(contact_number, ' ', ''), '-', ''), '+', ''), '(', ''), ')', '') LIKE :tail1 LIMIT 1)
            UNION ALL
            (SELECT lead_id AS id FROM ci_leads WHERE REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(contact_number, ' ', ''), '-', ''), '+', ''), '(', ''), ')', '') LIKE :tail2 LIMIT 1)
            UNION ALL
            (SELECT id FROM ci_broadcast_log WHERE REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '+', ''), '(', ''), ')', '') LIKE :tail3 AND broadcast_key <> 'follow_up_sewa' LIMIT 1)
            UNION ALL
            (SELECT id FROM ci_wa_outbox WHERE REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '+', ''), '(', ''), ')', '') LIKE :tail4 LIMIT 1)
            LIMIT 1
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':tail1' => $tail,
            ':tail2' => $tail,
            ':tail3' => $tail,
            ':tail4' => $tail,
        ]);
        return (bool) $stmt->fetchColumn();
    } catch (\Throwable $e) {
        logIt("ERROR isCrmOrBroadcastRecipient: " . $e->getMessage());
        return false;
    }
}

function sendWAGambar($phone, $urlGambar, $caption, $token, $url) {
    // ── LARANGAN KERAS: Nomor CRM Leads / Broadcast tidak boleh dikirimi media oleh bot ──
    if (empty($GLOBALS['_bot_wa_izinkan_crm']) && isCrmOrBroadcastRecipient($GLOBALS['_bot_wa_pdo'] ?? null, (string)$phone)) {
        logIt("SEND GAMBAR BLOCKED: phone=$phone terdaftar di CRM Leads / Broadcast (dilarang keras dibalas bot rental)");
        return false;
    }

    // Kirim GAMBAR lewat jembatan WA (/api/send-image). Dipakai untuk katalog:
    // dulu bot hanya mengirim link katalog, sekarang berkasnya ikut dikirim.
    // Jembatan membaca body sebagai form-urlencoded (bukan JSON) dan tidak
    // memeriksa header Authorization untuk rute ini.
    $url = waGatewayBaseUrl($url);
    $badan = http_build_query(array(
        'phone'   => $phone,
        'image'   => $urlGambar,
        'caption' => $caption,
    ));
    $ch = curl_init(rtrim($url, '/') . '/api/send-image');
    curl_setopt_array($ch, array(
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
        CURLOPT_POSTFIELDS     => $badan,
        // Disamakan dengan jalur kirim lain: 90 s -> 12 s.
        CURLOPT_TIMEOUT        => 12,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
    ));
    $raw  = curl_exec($ch);
    $err  = curl_error($ch);
    $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    logIt("KIRIM GAMBAR ke $phone -> HTTP $http" . ($err ? " err=$err" : '') . " " . substr((string) $raw, 0, 160));
    return $http >= 200 && $http < 300;
}

/**
 * Variasikan pembuka balasan bot (Owner 11 Des 2026).
 *
 * Masalah nyata: hampir semua chat dibuka "Siap kak!" / "Oke kak!" sehingga
 * pelanggan gampang menebak ini bot. Fungsi ini hanya mengubah kata pembuka
 * (tidak menyentuh isi, angka, syarat, atau tautan) dan tidak memakai pembuka
 * yang sama dua kali berturut-turut untuk nomor yang sama.
 */
function variasikanPembukaBot($msg) {
    $msg = (string) $msg;
    if ($msg === '') return $msg;
    if (!preg_match('/^(Siap kak|Oke kak|Halo kak|Baik kak|Siap|Oke|Halo)\s*([!,.]?)\s*/u', $msg, $m)) {
        return $msg;
    }
    $sisa = ltrim((string) mb_substr($msg, mb_strlen($m[0])));
    if ($sisa === '') return $msg;
    // Huruf pertama sisa dikecilkan supaya tetap wajar setelah pembuka baru.
    $sisa = mb_strtolower(mb_substr($sisa, 0, 1)) . mb_substr($sisa, 1);
    $variasi = ['Siap kak, ', 'Oke kak, ', 'Boleh kak, ', 'Baik kak, ', 'Oke, ', 'Siap, ', 'Nah kak, '];
    $nomor  = (string) ($GLOBALS['_bot_wa_customer_phone'] ?? '');
    $kunci  = '_bot_wa_pembuka_terakhir';
    $sebelum = $GLOBALS[$kunci] ?? '';
    $pilih = $variasi[array_rand($variasi)];
    if ($pilih === $sebelum) {
        $pilih = $variasi[(array_search($pilih, $variasi, true) + 1) % count($variasi)];
    }
    $GLOBALS[$kunci] = $pilih;
    logIt("PEMBUKA_DIVARIASI: {$sebelum} -> {$pilih} (phone={$nomor})");
    return $pilih . $sisa;
}

/**
 * Tempelkan link form pemesanan SEKALI per percakapan begitu pelanggan menyebut
 * lokasi/alamat dan balasan bukan penolakan jarak (Owner 11 Des 2026).
 *
 * Sebab: 60 hari terakhir hanya 55 dari 1.053 nomor chat yang pernah menerima link
 * form — kebocoran terbesar di corong sewa. Penjaga ini dipasang di sendWA() supaya
 * berlaku untuk SEMUA jalur (balasan AI maupun balasan siap-pakai seperti ongkir).
 */
function tempelLinkFormOtomatis($msg, $phone, $pdo = null, $paksa = false) {
    static $sudah = false;                       // satu kali per permintaan
    if ($sudah) return $msg;
    if (stripos((string) $msg, 'rental-public') !== false) return $msg;
    if (stripos((string) $msg, 'di luar jangkauan') !== false
        || stripos((string) $msg, 'belum bisa kami layani') !== false
        || stripos((string) $msg, 'belum bisa kami antar') !== false) return $msg;

    if (!$paksa) {
        $teksMasuk = (string) ($GLOBALS['_bot_wa_text_masuk'] ?? '');
        if ($teksMasuk === '') return $msg;
        $sebutLokasi = (strpos($teksMasuk, '[Lokasi:') !== false)
            || (bool) preg_match('/\b(jl\.?|jalan|gang|gg\.?|kel\.?|kec\.?|kecamatan|kelurahan|rt\.?\s*0?\d)\b/i', $teksMasuk);
        if (!$sebutLokasi) return $msg;
    }

    if (!$pdo instanceof \PDO) $pdo = $GLOBALS['_bot_wa_pdo'] ?? null;
    if (!$pdo instanceof \PDO) return $msg;
    try {
        $st = $pdo->prepare("SELECT COUNT(*) FROM bot_wa_history WHERE phone = ? AND role = 'assistant' AND content LIKE '%rental-public%'");
        $st->execute([$phone]);
        if ((int) $st->fetchColumn() > 0) return $msg;   // sudah pernah dikirim
    } catch (\Throwable $e) {
        logIt('FORM LINK: cek riwayat gagal: ' . $e->getMessage());
        return $msg;
    }
    $sudah = true;
    logIt("FORM LINK DITEMPELKAN: lokasi disebut, link form belum pernah dikirim ($phone)");
    return rtrim((string) $msg) . "\n\n" . \App\Libraries\BalasanManusia::pilih([
        "Kalau mau saya siapkan unitnya, datanya bisa diisi di sini ya kak: https://istanakomputer.com/HRIS/rental-public",
        "Biar unitnya bisa langsung kami siapkan, isi data sewanya di sini ya kak: https://istanakomputer.com/HRIS/rental-public",
    ]);
}

function sendWA($phone, $msg, $token, $url, $buttons = null, $link = null, $allowBlockedConversation = false) {
    // Semua balasan bot lewat sini — jadi cukup satu tambalan di pintu ini.
    $url = waGatewayBaseUrl($url);
    $GLOBALS['_bot_wa_suppressed_send'] = null;
    $groupId = GRUP_TIM_ISKOM_JID;
    $customerPhone = $GLOBALS['_bot_wa_customer_phone'] ?? '';
    $statePdo = $GLOBALS['_bot_wa_pdo'] ?? null;

    // ── LARANGAN KERAS: Nomor CRM Leads / Broadcast tidak boleh dibalas bot rental ──
    // Pengecualian: admin sengaja mengaktifkan ('*' dari HP) atau bot memutar pesan
    // tertinggal lewat jalur resume — keduanya sudah diperintahkan manusia.
    $izinkanCrm = !empty($GLOBALS['_bot_wa_izinkan_crm']);
    if (!$izinkanCrm && isCrmOrBroadcastRecipient($statePdo, (string)$phone)) {
        logIt("SEND BLOCKED: phone=$phone terdaftar di CRM Leads / Broadcast (dilarang keras dibalas bot rental)");
        $GLOBALS['_bot_wa_suppressed_send'] = ['phone' => $phone, 'content' => $msg];
        return 0;
    }

    // ── PENJAGA PAUSE ADMIN (perbaikan 22 Des 2026) ─────────────────────────
    // Admin sudah mengetik '#' untuk mengambil alih nomor ini, tetapi balasan
    // bot yang sedang diproses (panggilan AI 30-60 detik) tetap terkirim
    // sesudahnya karena pause hanya dicek di awal webhook. Cek ulang tepat
    // sebelum kirim: kalau nomor sedang di-pause admin, batalkan balasan.
    if (!$allowBlockedConversation && $phone !== $groupId && !($GLOBALS['_bot_wa_is_group'] ?? false)
        && $phone === $customerPhone && $phone !== '' && $statePdo instanceof PDO) {
        try {
            $pdoPause = pdoBotSegar($statePdo);
            $stPauseSend = $pdoPause->prepare("SELECT 1 FROM bot_paused_phones WHERE phone = ? AND status = 'paused' AND paused_by = 'admin' LIMIT 1");
            $stPauseSend->execute([$phone]);
            if ($stPauseSend->fetchColumn()) {
                logIt("SEND BLOCKED: phone=$phone sedang di-PAUSE admin (#) — balasan bot dibatalkan");
                $GLOBALS['_bot_wa_suppressed_send'] = ['phone' => $phone, 'content' => $msg];
                return 0;
            }
        } catch (\Throwable $e) {
            logIt("PENJAGA PAUSE ADMIN gagal cek: " . $e->getMessage());
        }
    }

    if (!$allowBlockedConversation && $phone === $customerPhone && $phone !== '' && $statePdo instanceof PDO) {
        // Sambungan bisa sudah diputus Hostinger selama panggilan AI (2006/2013).
        // Tanpa langkah ini, verifikasi state gagal -> balasan dibuang diam-diam.
        $statePdo = pdoBotSegar($statePdo);
        $terverifikasi    = false;
        $alasanVerifikasi = '';
        for ($coba = 1; $coba <= 2 && $statePdo instanceof PDO; $coba++) {
            try {
                if (!WhatsAppConversationState::allowsAutoReply($statePdo, $phone)) {
                    $state = getBotConversationState($statePdo, $phone);
                    logIt("SEND BLOCKED: phone=$phone state={$state['state']}");
                    $GLOBALS['_bot_wa_suppressed_send'] = ['phone' => $phone, 'content' => $msg];
                    return 0;
                }
                if (!WhatsAppConversationState::acquireReplySlot($statePdo, $phone)) {
                    logIt("SEND THROTTLED: customer sent a burst of messages, phone=$phone");
                    $GLOBALS['_bot_wa_suppressed_send'] = ['phone' => $phone, 'content' => $msg];
                    return 0;
                }
                $terverifikasi = true;
                break;
            } catch (\Throwable $e) {
                $alasanVerifikasi = $e->getMessage();
                logIt("SEND VERIFIKASI GAGAL (percobaan $coba/2) phone=$phone: " . $alasanVerifikasi);
                if ($coba === 1) {
                    $statePdo = pdoBotSegar($statePdo, true);
                    usleep(200000);
                }
            }
        }
        if (!$terverifikasi) {
            // Jangan buang balasan: titipkan ke antrean yang punya pengirim ulang
            // (`ci_wa_outbox` -> `php spark wa:outbox`), supaya pelanggan tetap dibalas.
            $idAntre = antrekanBalasanGagal($phone, $msg, 0, 'verifikasi-state');
            logIt("SEND DIALIHKAN KE ANTREAN: verifikasi state gagal total untuk $phone (" . $alasanVerifikasi . ') -> ci_wa_outbox id=' . $idAntre);
            $GLOBALS['_bot_wa_suppressed_send'] = ['phone' => $phone, 'content' => $msg];
            return 0;
        }
    }

    // $isGroupDilayani tidak bisa dipakai di sini: variabel itu milik method
    // webhook(), sedangkan fungsi ini tidak melihat lingkup pemanggilnya —
    // menyebutnya langsung = "Undefined variable" -> ErrorException -> HTTP 500
    // untuk setiap balasan. Nilainya dibaca dari $GLOBALS yang diisi webhook().
    $grupDilayani = (bool) ($GLOBALS['_bot_wa_is_group'] ?? false);
    // ── PENJAGA ANTI-SPAM KELUAR ────────────────────────────────────────────
    // Cegah bot mengirim balasan yang sama persis berulang kali dalam 90 detik
    // (mis. akibat burst pesan pendek atau retry gateway).
    if (!$allowBlockedConversation && $phone !== $groupId && !$grupDilayani && $phone === $customerPhone && $statePdo instanceof PDO) {
        try {
            $statePdo = pdoBotSegar($statePdo);
            $stmtOutDup = $statePdo->prepare("SELECT content FROM bot_wa_history WHERE phone = ? AND role = 'assistant' AND created_at >= NOW() - INTERVAL 90 SECOND ORDER BY id DESC LIMIT 3");
            $stmtOutDup->execute([$phone]);
            $recentOut = $stmtOutDup->fetchAll(PDO::FETCH_COLUMN);
            $curNorm = preg_replace('/\s+/', ' ', trim(mb_strtolower((string) $msg)));
            foreach ($recentOut as $prevOut) {
                $prevNorm = preg_replace('/\s+/', ' ', trim(mb_strtolower((string) $prevOut)));
                if ($prevNorm === '') continue;
                similar_text($prevNorm, $curNorm, $simPct);
                if ($prevNorm === $curNorm || $simPct >= 90.0) {
                    logIt("SEND DUPLICATE BLOCKED: balasan identik/mirip ({$simPct}%) sudah dikirim ke $phone dalam 90 detik");
                    $GLOBALS['_bot_wa_suppressed_send'] = ['phone' => $phone, 'content' => $msg];
                    return 0;
                }
            }
        } catch (\Throwable $e) {
            logIt("PENJAGA ANTI-SPAM KELUAR gagal cek: " . $e->getMessage());
        }
    }
    // Variasi pembuka hanya untuk balasan ke PELANGGAN (bukan notifikasi grup admin):
    // hindari semua chat dibuka dengan kata yang sama (Owner 11 Des 2026).
    if ($phone !== $groupId && !$grupDilayani) {
        $msg = variasikanPembukaBot($msg);
    }
    if ($phone !== $groupId && !$grupDilayani) {
        // Notifikasi grup admin jika pesan adalah penyambungan ke admin
        $isRedirection = (stripos($msg, 'sambungkan ke admin') !== false);
                         
        if ($isRedirection) {
            $displayPhone = $phone;
            if (substr($phone, 0, 2) === '62') {
                $displayPhone = '0' . substr($phone, 2);
            }
            $groupMsg = "Hi ada chat di wa bisnis yang perlu di balas dari nomor " . $displayPhone;
            logIt("GROUP NOTIFICATION: Sending notify to group $groupId for phone $phone");
            sendWA($groupId, $groupMsg, $token, $url);
        }
    }

    // ── GAYA MANUSIA (satu pintu) ───────────────────────────────────────────
    // Permintaan Owner 15 Okt 2026: balasan jangan sampai terbaca sebagai bot.
    // Balasan ke PELANGGAN (bukan grup, bukan admin) dirapikan, dipecah jadi 1–3
    // gelembung pendek, diberi jeda menulis yang wajar, dan didahului indikator
    // "sedang menulis" bila jembatan mendukung. Balasan tombol/link dan pesan ke
    // grup/admin TIDAK diubah supaya alur lama tetap bekerja apa adanya.
    if ($buttons === null && $link === null && $phone !== '' && $phone === $customerPhone
        && !$grupDilayani && BalasanManusia::bolehDikirim($msg)) {
        try {
            $hasil = BalasanManusia::kirim($phone, $msg, $token, $url);
            return $hasil['http'];
        } catch (\Throwable $e) {
            // Gaya manusia TIDAK BOLEH mematikan balasan: gagal -> kirim apa adanya.
            logIt('BALASAN MANUSIA gagal, kirim sebagai satu pesan: ' . $e->getMessage());
        }
    }

    if ($link) {
        $endpoint = '/api/v2/send-link';
        $payload = json_encode(array(
            'phone' => $phone,
            'link'  => $link,
            'text'  => $msg
        ));
        $contentType = 'application/json';
    } elseif ($buttons) {
        $endpoint = '/api/v2/send-button';
        $payload = json_encode(array(
            'phone' => $phone,
            'message' => $msg,
            'footer' => 'Istana Komputer - Rental Laptop',
            'buttons' => $buttons
        ));
        $contentType = 'application/json';
    } else {
        $endpoint = '/api/send-message';
        $payload = http_build_query(array(
            'phone' => $phone,
            'message' => $msg
        ));
        $contentType = 'application/x-www-form-urlencoded';
    }

    // Keputusan Owner 14 Okt 2026: percobaan kirim 3 -> 2.
    $maxRetries = 2;
    $attempt = 0;
    $http = 0;
    $raw = '';

    while ($attempt < $maxRetries) {
        $attempt++;
        $ch = curl_init($url . $endpoint);
        curl_setopt_array($ch, array(
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4,
            CURLOPT_HTTPHEADER => array(
                'Authorization: ' . $token,
                'Content-Type: ' . $contentType
            ),
            CURLOPT_POSTFIELDS => $payload,
            // Keputusan Owner 14 Okt 2026: batas tunggu kirim 30 s -> 12 s.
            CURLOPT_TIMEOUT => 12,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0
        ));
        $raw = curl_exec($ch);
        $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        logIt("SEND Attempt $attempt to $phone endpoint=$endpoint HTTP=$http response=".substr($raw, 0, 200));

        if ($http === 200) {
            break;
        }

        if ($attempt < $maxRetries) {
            usleep(1000000); // Wait 1 second before retrying
        }
    }

    // Keputusan Owner 14 Okt 2026: bila semua percobaan habis dan kirim tetap
    // gagal, pesan TIDAK hilang diam-diam. Sejak 15 Okt 2026 kegagalan ini masuk
    // ke antrean yang PUNYA PEMBACA (`ci_wa_outbox` -> `php spark wa:outbox`,
    // batas 3 percobaan + jeda makin panjang + satu peringatan per jam), bukan
    // lagi hanya ke berkas `bot/wa_gagal_antrean.jsonl` yang tidak dibaca siapa pun.
    // Tidak boleh melempar galat (kalau tidak, webhook balas HTTP 500).
    if ($http !== 200) {
        $idAntre = antrekanBalasanGagal($phone, $msg, $http, $endpoint);
        if ($idAntre > 0) {
            logIt("SEND GAGAL TOTAL: phone=$phone endpoint=$endpoint http=$http -> antrean kirim ulang ci_wa_outbox id=$idAntre");
        } else {
            logIt("SEND GAGAL TOTAL: phone=$phone endpoint=$endpoint http=$http -> GAGAL masuk antrean (periksa sambungan basis data/webhook)");
        }
    }

    return $http;
}

/**
 * Masukkan balasan bot yang gagal terkirim ke antrean `WaOutbox` (tabel
 * `ci_wa_outbox`) — antrean yang punya pengirim ulang, batas percobaan, dan
 * peringatan. Kembalian: id baris antrean (0 bila antrean tidak bisa ditulis).
 *
 * Sebab nyata 15 Okt 2026 19:24: balasan ke 62895384314416 (`SEND HTTP 0`) hanya
 * ditulis ke `bot/wa_gagal_antrean.jsonl` — berkas yang TIDAK PUNYA PEMBACA, jadi
 * balasannya tidak pernah dikirim ulang dan tidak ada satu pun peringatan ke manusia.
 * Tambahan: salinan HRIS di VPS memetakan jalur berkas itu ke folder yang tidak ada,
 * sehingga jejaknya pun hilang. Karena itu antrean (basis data) yang jadi SUMBER
 * KEBENARAN; berkas jsonl hanya jejak tambahan dan ditulis kalau foldernya ada.
 *
 * Fungsi ini TIDAK boleh melempar galat: dipanggil dari jalur webhook.
 */
function antrekanBalasanGagal($phone, $msg, $http, $endpoint = '') {
    $id = 0;
    $sebab = 'SEND HTTP ' . (int) $http . ($endpoint !== '' ? ' dari ' . $endpoint : '');
    try {
        // Pakai PDO yang sudah disambung webhook (connectDB()) supaya tidak membuat
        // sambungan kedua; kalau tidak ada, WaOutbox menyambung sendiri.
        if (isset($GLOBALS['_bot_wa_pdo']) && $GLOBALS['_bot_wa_pdo'] instanceof \PDO) {
            \App\Libraries\WaOutbox::setPdoProvider(function () {
                return (isset($GLOBALS['_bot_wa_pdo']) && $GLOBALS['_bot_wa_pdo'] instanceof \PDO)
                    ? $GLOBALS['_bot_wa_pdo'] : null;
            });
        }
        // Kunci dedupe memuat sidik isi pesan: dua balasan BERBEDA ke satu nomor pada
        // hari yang sama harus jadi dua baris (kalau digabung, teks pesan pertama yang
        // menang dan pesan kedua hilang — persis kasus 19:24:27 & 19:24:40).
        $kunci = 'bot_balasan:' . $phone . ':' . date('Ymd') . ':' . substr(md5((string) $msg), 0, 12);
        $id = \App\Libraries\WaOutbox::simpan('bot_balasan', (string) $phone, '', (string) $msg, (int) $http, $sebab, $kunci);
    } catch (\Throwable $e) {
        logIt('SEND GAGAL TOTAL: phone=' . $phone . ' antrean kirim ulang gagal disimpan: ' . $e->getMessage());
    }

    // Jejak berkas — BUKAN sumber kebenaran. Hanya ditulis kalau foldernya benar-benar
    // ada dan bisa ditulis; dulu jalur ini menunjuk folder yang tidak ada (salinan VPS)
    // dan gagal tanpa suara.
    try {
        $folder = dirname(ANTREAN_GAGAL_FILE);
        if (is_dir($folder) && is_writable($folder)) {
            file_put_contents(
                ANTREAN_GAGAL_FILE,
                json_encode(array(
                    'waktu'    => date('c'),
                    'phone'    => $phone,
                    'endpoint' => $endpoint,
                    'http'     => $http,
                    'antrean'  => $id,
                    'pesan'    => $msg,
                ), JSON_UNESCAPED_UNICODE) . "\n",
                FILE_APPEND | LOCK_EX
            );
        }
    } catch (\Throwable $e) {
        // jejak adalah bonus; kegagalannya tidak boleh mengganggu jalur kirim
    }

    return $id;
}

function callAI($endpoint, $apiKey, $model, $system, $messages) {
    $cleaned = array();
    foreach ($messages as $m) {
        if (empty(trim($m['content'] ?? ''))) continue;
        if (!empty($cleaned) && end($cleaned)['role'] === $m['role']) {
            $last = array_pop($cleaned);
            $last['content'] .= "\n" . $m['content'];
            $cleaned[] = $last;
        } else {
            $cleaned[] = array('role' => $m['role'], 'content' => $m['content']);
        }
    }
    while (!empty($cleaned) && $cleaned[0]['role'] !== 'user') {
        array_shift($cleaned);
    }
    if (empty($cleaned)) {
        $cleaned = array(array('role' => 'user', 'content' => 'Halo'));
    }

    $body = json_encode(array(
        'model'       => $model,
        'messages'    => array_merge(
            array(array('role' => 'system', 'content' => $system)),
            $cleaned
        ),
        'max_tokens'  => 600,
        'temperature' => 0.75
    ));

    $maxRetries = 3;
    $attempt = 0;
    $raw = '';
    $err = '';
    $http = 0;

    while ($attempt < $maxRetries) {
        $attempt++;
        $ch = curl_init($endpoint);
        curl_setopt_array($ch, array(
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_IPRESOLVE      => CURL_IPRESOLVE_V4,
            CURLOPT_HTTPHEADER     => array(
                'Content-Type: application/json',
                'Authorization: Bearer '.$apiKey
            ),
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_TIMEOUT        => 30,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0
        ));
        $raw  = curl_exec($ch);
        $err  = curl_error($ch);
        $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        logIt("AI Attempt $attempt: HTTP=$http cerr=$err raw=".substr($raw, 0, 300));

        if ($http === 200 && !empty($raw)) {
            $data = json_decode($raw, true);
            if (isset($data['choices'][0]['message']['content'])) {
                return trim($data['choices'][0]['message']['content']);
            }
        }
        
        if ($attempt < $maxRetries) {
            usleep(1000000); // Wait 1 second before retrying
        }
    }

    return '';
}

function connectRedis() {
    static $redis = null;
    if ($redis !== null) {
        return $redis;
    }
    if (!class_exists('Predis\Client')) {
        return null;
    }
    try {
        $cfg = botLoadConfig();
        $redisConf = $cfg['redis'] ?? null;
        // Hanya hubungkan ke Redis jika secara eksplisit diaktifkan dan host terdefinisi
        if (!$redisConf || empty($redisConf['enabled']) || empty($redisConf['host'])) {
            $redis = false;
            return null;
        }
        $redis = new Predis\Client([
            'scheme' => 'tcp',
            'host'   => $redisConf['host'] ?? '127.0.0.1',
            'port'   => $redisConf['port'] ?? 6379,
            'password' => $redisConf['password'] ?? null,
            'timeout' => 0.5,
        ]);
        $redis->ping();
        return $redis;
    } catch (Exception $e) {
        logIt("REDIS CONNECTION ERROR: " . $e->getMessage());
        $redis = false; // Mark connection as failed so we don't retry on every call
        return null;
    }
}

function peranRiwayat($role, $content) {
    // Tulisan MANUSIA (admin) dari sisi kita: dikirim ke AI sebagai ucapan pihak kita
    // (peran 'assistant'), tetapi DIBERI AWALAN supaya AI tahu itu janji manusia dan
    // tidak menyangkalnya. Peran 'admin' tidak dikenal API AI, jadi harus dipetakan.
    if ($role === 'admin') {
        return array('role' => 'assistant', 'content' => '[ADMIN ISTANA KOMPUTER] ' . $content);
    }
    return array('role' => $role, 'content' => $content);
}

function getHistory($pdo, $phone, $limit) {
    $redis = connectRedis();
    if ($redis) {
        try {
            $key = "history:" . $phone;
            $list = $redis->lrange($key, 0, -1);
            $out = array();
            foreach ($list as $item) {
                $decoded = json_decode($item, true);
                if ($decoded) {
                    $out[] = peranRiwayat($decoded['role'], $decoded['content']);
                }
            }
            if (count($out) > $limit) {
                $out = array_slice($out, -$limit);
            }
            logIt("REDIS HISTORY loaded: ".count($out)." messages untuk $phone");
            return $out;
        } catch (Exception $e) {
            logIt("REDIS getHistory failed: " . $e->getMessage() . ". Falling back to MySQL.");
        }
    }

    $limit = (int)$limit;
    $stmt  = $pdo->prepare(
        "SELECT role, content FROM bot_wa_history
         WHERE phone = ?
         ORDER BY id DESC
         LIMIT $limit"
    );
    $stmt->execute(array($phone));
    $rows = array_reverse($stmt->fetchAll(PDO::FETCH_ASSOC));
    $out  = array();
    foreach ($rows as $r) {
        $out[] = peranRiwayat($r['role'], $r['content']);
    }
    logIt("MYSQL HISTORY loaded (fallback): ".count($out)." messages untuk $phone");
    return $out;
}

function saveHistory($pdo, $phone, $role, $content) {
    $suppressed = $GLOBALS['_bot_wa_suppressed_send'] ?? null;
    if ($role === 'assistant' && $suppressed && $suppressed['phone'] === $phone && $suppressed['content'] === $content) {
        $GLOBALS['_bot_wa_suppressed_send'] = null;
        logIt("HISTORY SKIPPED: automatic response was not sent to $phone");
        return;
    }

    $redis = connectRedis();
    if ($redis) {
        try {
            $key = "history:" . $phone;
            $data = json_encode(array(
                'role' => $role,
                'content' => $content,
                'timestamp' => time()
            ), JSON_UNESCAPED_UNICODE);
            
            $redis->rpush($key, $data);
            $redis->ltrim($key, -20, -1);
            $redis->expire($key, 86400); // 24 hours TTL
            
            logIt("REDIS HISTORY saved for $phone");
            return;
        } catch (Exception $e) {
            logIt("REDIS saveHistory failed: " . $e->getMessage() . ". Falling back to MySQL.");
        }
    }

    // Koneksi MySQL Hostinger diputus setelah ~20 detik menganggur (terbukti:
    // "Lost connection to MySQL server during query ... Connection reset by peer",
    // galat 2013). Penulisan riwayat ini terjadi SETELAH panggilan AI + kirim WA yang
    // bisa makan puluhan detik, sehingga $pdo sudah mati dan execute() melempar
    // PDOException -> dulu seluruh webhook ikut 500 dan baris riwayat pelanggan hilang.
    // Obatnya: sambung ulang lalu tulis sekali lagi. Fungsi ini tidak boleh melempar.
    $tulisRiwayat = function (PDO $db) use ($phone, $role, $content) {
        $db->prepare(
            "INSERT INTO bot_wa_history (phone, role, content) VALUES (?, ?, ?)"
        )->execute(array($phone, $role, $content));

        $db->prepare(
            "DELETE FROM bot_wa_history
             WHERE phone = ?
             AND id NOT IN (
                 SELECT id FROM (
                     SELECT id FROM bot_wa_history
                     WHERE phone = ?
                     ORDER BY id DESC
                     LIMIT 20
                 ) t
             )"
        )->execute(array($phone, $phone));
    };

    try {
        $tulisRiwayat($pdo);
    } catch (\Throwable $e) {
        logIt("HISTORY RETRY: koneksi basis data terputus (" . $e->getMessage() . ") untuk $phone — sambung ulang lalu tulis lagi");
        try {
            $pdo = connectDB();
            $GLOBALS['_bot_wa_pdo'] = $pdo;
            $tulisRiwayat($pdo);
            logIt("HISTORY RETRY: riwayat berhasil ditulis setelah sambung ulang untuk $phone");
        } catch (\Throwable $e2) {
            logIt("HISTORY GAGAL ditulis untuk $phone: " . $e2->getMessage());
        }
    }
}

function getCustomer($pdo, $phone) {
    $suffix = substr(preg_replace('/\D/', '', $phone), -9);

    // Cari di ci_rentals dulu
    $stmt = $pdo->prepare(
        "SELECT nama_pribadi, whatsapp, status, invoice_date, invoice_due_date, lama_sewa, harga_harian, invoice_number, status_pembayaran, payment_status
         FROM ci_rentals
         WHERE REGEXP_REPLACE(whatsapp, '[^0-9]', '') LIKE ?
         ORDER BY created_at DESC LIMIT 1"
    );
    $stmt->execute(['%'.$suffix]);
    $rental = $stmt->fetch(PDO::FETCH_ASSOC);
    logIt("getCustomer suffix=$suffix ci_rentals=".($rental ? $rental['nama_pribadi'] : 'NOT FOUND'));
    if ($rental) return array_merge($rental, ['_source' => 'ci_rentals']);

    // Fallback ke tabel lama
    $stmt = $pdo->prepare(
        "SELECT * FROM data_penyewa_perusahaan WHERE no_telpon LIKE ? LIMIT 1"
    );
    $stmt->execute(['%'.$suffix]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

function buildGreeting($c, $name) {
    if (!$c) return "Pelanggan baru (belum ada data sewa).";
    if (($c['_source'] ?? '') === 'ci_rentals') {
        $nama    = $c['nama_pribadi']      ?? '-';
        $order   = $c['invoice_number']    ?? '-';
        $status  = $c['status']            ?? '-';
        $bayar   = $c['status_pembayaran'] ?? '-';
        $start   = $c['invoice_date']      ?? '-';
        $end     = $c['invoice_due_date']  ?? '-';
        $dur     = $c['lama_sewa']         ?? '-';
        if (strtolower((string)$status) === 'pending') {
            return "Pelanggan: {$nama}, no order: {$order}, status sewa: pending (menunggu verifikasi admin), status bayar: {$bayar}, rencana sewa: {$start} s/d {$end} ({$dur} hari). Pengajuan data sewa sudah masuk, sampaikan bahwa data segera kami verifikasi ya kak, nanti kami info kembali.";
        }
        return "Pelanggan: {$nama}, no order: {$order}, status sewa: {$status}, status bayar: {$bayar}, sewa: {$start} s/d {$end} ({$dur} hari). Pelanggan ini SUDAH memiliki pesanan aktif, jangan tanyakan booking lagi.";
    }
    return "Pelanggan: {$c['nama_penanggung_jawab']}, laptop: {$c['kode_laptop']}, status: {$c['status_pembayaran']}.";
}

function sapaanWaktuList(): array {
    // Sapaan harus cocok dengan jam WIB sekarang (jangan ucapkan "Malam kak" siang hari).
    $jam = (int) (new \DateTime('now', new \DateTimeZone('Asia/Jakarta')))->format('G');
    if ($jam >= 4 && $jam <= 10)  $waktu = 'Selamat pagi kak!';
    elseif ($jam >= 11 && $jam <= 14) $waktu = 'Selamat siang kak!';
    elseif ($jam >= 15 && $jam <= 17) $waktu = 'Selamat sore kak!';
    else $waktu = 'Selamat malam kak!';
    return ['Halo kak!', 'Hai kak!', $waktu, 'Halo kak,'];
}

function buildDeliveryContext(): string {
    // Wajib pakai backslash: file ini di namespace App\Controllers\Erp, jadi
    // "new DateTimeZone(...)" dicari sebagai App\Controllers\Erp\DateTimeZone
    // dan berujung fatal error 500. DateTimeZone tidak ada di daftar use.
    $tz    = new \DateTimeZone('Asia/Jakarta');
    $now   = new DateTime('now', $tz);
    $hari  = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
    $cut   = (clone $now)->setTime(16, 30);

    $eta = clone $now;
    $sameDayOk = ($now < $cut) && ((int)$now->format('w') !== 0);
    if (!$sameDayOk) {
        $eta->modify('+1 day');
    }
    while ((int)$eta->format('w') === 0) {     // Minggu tidak ada pengantaran
        $eta->modify('+1 day');
    }

    $sameDay = $eta->format('Y-m-d') === $now->format('Y-m-d');
    $out  = "[WAKTU_SAAT_INI] {$hari[(int)$now->format('w')]}, " . $now->format('d-m-Y H:i') . " WIB\n";
    $out .= "[JADWAL_ANTAR] Pengantaran paling cepat: "
          . ($sameDay ? "HARI INI (order masuk sebelum 16:30)" : "{$hari[(int)$eta->format('w')]}, " . $eta->format('d-m-Y'))
          . ". Jam pengantaran kurir HANYA 09:00–17:30 WIB. Cutoff order 16:30 WIB. Hari Minggu tidak ada pengantaran.";
    if (!$sameDay) {
        $out .= " Pengantaran HARI INI sudah TIDAK BISA. Jangan menawarkannya.";
    }
    return $out;
}
function isLaptopQuery($text) {
    $keywords = array(
        'katalog', 'daftar laptop', 'laptop apa', 'ada laptop', 'stok laptop',
        'spek', 'spesifikasi', 'ram', 'processor', 'hardisk', 'ssd',
        'tipe laptop', 'jenis laptop', 'laptop yang', 'laptop tersedia',
        'mau sewa', 'mau rental', 'info laptop', 'harga laptop', 'harga sewa',
        'biaya', 'tarif', 'bayar berapa', 'pricelist', 'daftar harga',
        'laptop murah', 'laptop gaming', 'laptop kerja', 'rekomendasi laptop',
        'per hari', 'perhari', 'sehari', 'berapa sewa', 'sewa berapa', 'sewa per', 'harga per', 'sewanya berapa'
    );
    $textLower = strtolower($text);
    
    // Exclude queries about guarantees, requirements, deposit, delivery/shipping, or COD so they are handled by the AI
    $exclude = array('jaminan', 'syarat', 'dokumen', 'deposit', 'ongkir', 'ongkos kirim', 'kirim', 'antar', 'cod', 'bayar ditempat', 'bayar di tempat');
    foreach ($exclude as $ex) {
        if (strpos($textLower, $ex) !== false) return false;
    }

    foreach ($keywords as $kw) {
        if (strpos($textLower, $kw) !== false) return true;
    }
    return false;
}

// ── Cek apakah pesan adalah permintaan install aplikasi ──────────────────
function isInstallQuery($text) {
    $keywords = ['install', 'instal', 'pasang', 'dipasangin', 'tolong install',
                 'minta install', 'bisa install', 'diinstall', 'di install', 'install dong'];
    $textLower = strtolower($text);
    foreach ($keywords as $kw) {
        if (strpos($textLower, $kw) !== false) return true;
    }
    return false;
}

/**
 * Daftar aplikasi yang boleh di-install.
 *
 * Dibaca dari $GLOBALS, bukan variabel tingkat berkas: CodeIgniter memuat berkas
 * controller ini lewat include di dalam sebuah method, sehingga variabel tingkat
 * berkas (mis. `$ALLOWED_APPS = [...]`) mati bersama selesainya include dan tidak
 * pernah terlihat oleh webhook() -> "Undefined variable" -> HTTP 500.
 */
function daftarAplikasiDiizinkan(): array {
    return $GLOBALS['_allowed_apps'] ?? [];
}

$GLOBALS['_allowed_apps'] = [
    'office'             => 'Microsoft Office (Word, Excel, PowerPoint)',
    'microsoft office'   => 'Microsoft Office (Word, Excel, PowerPoint)',
    'ms office'          => 'Microsoft Office (Word, Excel, PowerPoint)',
    'word'               => 'Microsoft Word',
    'excel'              => 'Microsoft Excel',
    'powerpoint'         => 'Microsoft PowerPoint',
    'libreoffice'        => 'LibreOffice',
    'libre office'       => 'LibreOffice',
    'browser'            => 'Browser (Chrome / Firefox / Edge)',
    'chrome'             => 'Google Chrome',
    'google chrome'      => 'Google Chrome',
    'firefox'            => 'Mozilla Firefox',
    'mozilla'            => 'Mozilla Firefox',
    'edge'               => 'Microsoft Edge',
    'zoom'               => 'Zoom Meeting',
    'zoom meeting'       => 'Zoom Meeting',
    'zoom cloud'         => 'Zoom Cloud Meeting',
];

function detectAllowedApp($text, $allowedApps) {
    $textLower = strtolower($text);
    // Prioritaskan key yang lebih panjang dulu agar "google chrome" menang atas "chrome"
    $keys = array_keys($allowedApps);
    usort($keys, function($a, $b) { return strlen($b) - strlen($a); });
    foreach ($keys as $key) {
        if (strpos($textLower, $key) !== false) return ['key' => $key, 'label' => $allowedApps[$key]];
    }
    return null;
}

function detectDisallowedApp($text) {
    $known = ['autocad', 'photoshop', 'illustrator', 'premiere', 'after effects',
              'coreldraw', 'corel draw', 'sketchup', 'solidworks', 'matlab',
              'game', 'steam', 'antivirus', 'vpn', 'blender', 'davinci', 'figma',
              'android studio', 'visual studio', 'netbeans', 'eclipse'];
    $textLower = strtolower($text);
    foreach ($known as $app) {
        if (strpos($textLower, $app) !== false) return ucfirst($app);
    }
    return false;
}

// ── Ambil semua laptop dari tabel mas_laptop ────────────────────
function getLaptopCatalog($pdo) {
    try {
        $rows = $pdo->query(
            "SELECT kode_laptop, nama_laptop, ram, hardisk, ukuran_layar, procesor, kondisi, catatan
             FROM mas_laptop
             ORDER BY nama_laptop ASC
             LIMIT 50"
        )->fetchAll(PDO::FETCH_ASSOC);
        logIt("CATALOG rows=".count($rows));
        return $rows;
    } catch (Exception $e) {
        logIt("ERROR getLaptopCatalog: ".$e->getMessage());
        return array();
    }
}

function filterMasHargaTiers(array $rows, string $jenisHarga = 'pribadi', string $satuan = 'hari'): array {
    $jenisHarga = strtolower(trim($jenisHarga));
    $satuan = strtolower(trim($satuan)) === 'bulan' ? 'bulan' : 'hari';
    $filtered = array_values(array_filter($rows, function ($r) use ($satuan) {
        $s = strtolower(trim((string)($r['satuan'] ?? 'hari')));
        if ($s === '') $s = 'hari';
        return $s === $satuan;
    }));
    $keyFn = function ($r) {
        return strtolower(trim((string)($r['nama_group'] ?? ''))) . '|' . (int)($r['min_qty'] ?? ($r['nama_harga'] ?? 0)) . '|' . (string)($r['max_qty'] ?? ($r['nama_harga2'] ?? ''));
    };
    $specific = [];
    if ($jenisHarga !== '' && $jenisHarga !== 'semua') {
        foreach ($filtered as $r) {
            $rj = strtolower(trim((string)($r['jenis_harga'] ?? 'semua')));
            if ($rj === '') $rj = 'semua';
            if ($rj === $jenisHarga) {
                $specific[$keyFn($r)] = true;
            }
        }
    }
    $out = [];
    foreach ($filtered as $r) {
        $rj = strtolower(trim((string)($r['jenis_harga'] ?? 'semua')));
        if ($rj === '') $rj = 'semua';
        if ($rj === 'semua') {
            if (isset($specific[$keyFn($r)])) continue;
            $out[] = $r;
        } elseif ($rj === $jenisHarga) {
            $out[] = $r;
        }
    }
    return $out;
}

function getRentalPrices($pdo, $group = null, $jenisHarga = 'pribadi') {
    try {
        if ($group) {
            $stmt = $pdo->prepare("SELECT kode_harga, nama_group, nama_harga as min_qty, nama_harga2 as max_qty, harga as price_per_unit, COALESCE(NULLIF(jenis_harga, ''), 'semua') as jenis_harga, COALESCE(NULLIF(satuan, ''), 'hari') as satuan
                                   FROM mas_harga 
                                   WHERE LOWER(nama_group) = LOWER(?) 
                                   ORDER BY CAST(nama_harga AS UNSIGNED) ASC");
            $stmt->execute([$group]);
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $rows = $pdo->query("SELECT kode_harga, nama_group, nama_harga as min_qty, nama_harga2 as max_qty, harga as price_per_unit, COALESCE(NULLIF(jenis_harga, ''), 'semua') as jenis_harga, COALESCE(NULLIF(satuan, ''), 'hari') as satuan
                                FROM mas_harga 
                                ORDER BY nama_group ASC, CAST(nama_harga AS UNSIGNED) ASC")->fetchAll(PDO::FETCH_ASSOC);
        }
        return filterMasHargaTiers($rows, $jenisHarga, 'hari');
    } catch (Exception $e) {
        logIt("ERROR getRentalPrices: ".$e->getMessage());
        return array();
    }
}

function formatRentalPriceList($prices, $specificGroup = null) {
    if (empty($prices)) return "";
    
    // Group prices by nama_group
    $grouped = [];
    foreach ($prices as $p) {
        $grp = strtoupper(trim($p['nama_group'] ?? 'Default'));
        $grouped[$grp][] = $p;
    }
    
    $titleSuffix = $specificGroup ? " CORE " . strtoupper($specificGroup) : "";
    $msg = "Harga sewa laptop{$titleSuffix} (per hari):\n\n";
    
    foreach ($grouped as $grp => $items) {
        if (!$specificGroup) {
            $msg .= "Laptop Core " . $grp . ":\n";
        }
        foreach ($items as $p) {
            $price = number_format((float)$p['price_per_unit'], 0, ',', '.');
            $min = (int)$p['min_qty'];
            $max = ($p['max_qty'] !== null && $p['max_qty'] !== '') ? (int)$p['max_qty'] : null;
            if ($max === null || $max >= 999999) {
                $range = "{$min}+ hari";
            } elseif ($min === $max) {
                $range = "{$min} hari";
            } else {
                $range = "{$min}–{$max} hari";
            }
            $msg .= "{$range}: Rp{$price}/hari\n";
        }
        $msg .= "\n";
    }
    
    $msg .= "\nCatatan: harga di atas belum termasuk deposit Rp 700.000 (dikembalikan saat laptop kembali dalam kondisi baik) dan ongkos kirim kalau diantar.\n";
    return $msg;
}

// ── BARU: Format katalog laptop jadi teks WA yang rapi ───────────
function formatLaptopCatalog($laptops, $pdo) {
    $msg = "https://wa.me/c/6281210846420\n\n"; // Link di awal untuk link preview
    // Pembuka & penutup divariasikan (Owner 11 Des 2026): sebelumnya semua katalog
    // dibuka "Boleh kak! 😊" dan ditutup pertanyaan yang sama persis.
    $msg .= BalasanManusia::pilih(['Boleh kak,', 'Bisa kak,', 'Oke kak,', 'Boleh banget kak,', 'Iya kak,']) . " 😊\n\n";
    $msg .= "Katalog lengkap laptop sewa kami bisa langsung dicek pada link di atas. Di sana sudah ada pilihan unit, spek, dan fotonya.\n\n";
    $msg .= "Cek via website: https://istanakomputer.com\n\n";
    $msg .= BalasanManusia::pilih([
        "Kalo ada yang cocok atau mau tanya spesifikasi tertentu, langsung bilang ya kak!",
        "Kalau ada yang menarik atau mau tanya speknya, tinggal chat ya kak.",
        "Ada yang mau ditanyain soal unitnya? Tinggal bilang aja kak.",
    ]) . "\n\n";
    $msg .= BalasanManusia::pilih([
        "Mau sewa untuk pribadi atau perusahaan nih?",
        "Rencananya buat pribadi atau kantor kak?",
        "Ini buat kebutuhan pribadi atau perusahaan kak?",
    ]);

    return $msg;
}

function buildFullKnowledge($pdo) {
    $out = array();

    try {
        $rows = $pdo->query(
            "SELECT kategori, judul, isi FROM ai_knowledge WHERE aktif=1 ORDER BY kategori, id"
        )->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $out[] = "[{$r['kategori']}] {$r['judul']}:\n{$r['isi']}";
        }
    } catch (Exception $e) {}

    // Laptop knowledge dari mas_laptop
    try {
        $rows = $pdo->query(
            "SELECT kode_laptop, nama_laptop, ram, hardisk, ukuran_layar, procesor, kondisi, stok, price_group
             FROM mas_laptop
             ORDER BY nama_laptop ASC
             LIMIT 50"
        )->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $stokCount = (int)($r['stok'] ?? 0);
            $stokText = ($stokCount > 0) ? "{$stokCount} unit tersedia" : "HABIS / KOSONG (jangan ditawarkan/direkomendasikan, katakan sedang kosong jika ditanya)";
            $grp = !empty($r['price_group']) ? " | Group: {$r['price_group']}" : "";
            // Ukuran layar wajib ikut: pelanggan sering bertanya "berapa inci" dan bot
            // dulu menjawab "belum bisa dipastikan" padahal datanya ada (per unit).
            $layar = !empty($r['ukuran_layar']) ? " | Layar: {$r['ukuran_layar']}" : "";
            $out[] = "[LAPTOP] {$r['kode_laptop']} {$r['nama_laptop']} | CPU:{$r['procesor']} RAM:{$r['ram']} HDD:{$r['hardisk']}{$layar} Kondisi:{$r['kondisi']}{$grp} | Stok: {$stokText}";
        }
        logIt("KNOWLEDGE laptop=".count($rows));
    } catch (Exception $e) { logIt("WARN knowledge laptop: ".$e->getMessage()); }

    // Tabel harga bertingkat dari mas_harga (https://istanakomputer.com/HRIS/erp/laptop-price)
    try {
        $priceRows = $pdo->query(
            "SELECT kode_harga, nama_group, nama_harga as min_qty, nama_harga2 as max_qty, harga as price_per_unit,
                    COALESCE(NULLIF(jenis_harga, ''), 'semua') as jenis_harga,
                    COALESCE(NULLIF(satuan, ''), 'hari') as satuan
             FROM mas_harga
             ORDER BY nama_group ASC, CAST(nama_harga AS UNSIGNED) ASC"
        )->fetchAll(PDO::FETCH_ASSOC);

        if ($priceRows) {
            $formatTierLine = function ($t, $unitLabel) {
                $min = (int)$t['min_qty'];
                $max = ($t['max_qty'] !== null && $t['max_qty'] !== '') ? (int)$t['max_qty'] : null;
                $hrg = number_format((float)$t['price_per_unit'], 0, ',', '.');
                if ($max === null || $max >= 999999) {
                    return "  - Sewa {$min} {$unitLabel} ke atas: Rp{$hrg}/{$unitLabel}\n";
                } elseif ($min === $max) {
                    return "  - Sewa {$min} {$unitLabel}: Rp{$hrg}/{$unitLabel}\n";
                }
                return "  - Sewa {$min}–{$max} {$unitLabel}: Rp{$hrg}/{$unitLabel}\n";
            };

            $pribadiDaily = filterMasHargaTiers($priceRows, 'pribadi', 'hari');
            $perusahaanDaily = filterMasHargaTiers($priceRows, 'perusahaan', 'hari');
            $perusahaanMonthly = filterMasHargaTiers($priceRows, 'perusahaan', 'bulan');

            $groupedPribadi = [];
            foreach ($pribadiDaily as $pr) {
                $grp = strtoupper(trim($pr['nama_group'] ?? 'Default'));
                $groupedPribadi[$grp][] = $pr;
            }

            $priceKnowledge = "[HARGA_SEWA] Tabel harga sewa resmi berdasarkan jenis penyewa, tipe prosesor (group), dan durasi sewa (data master resmi https://istanakomputer.com/HRIS/erp/laptop-price & form rental-public):\n\n";

            foreach ($groupedPribadi as $grp => $tiers) {
                $priceKnowledge .= "=== DAFTAR HARGA SEWA PRIBADI (HARIAN) — CORE {$grp} ===\n";
                foreach ($tiers as $t) {
                    $priceKnowledge .= $formatTierLine($t, 'hari');
                }
                $priceKnowledge .= "\n";
            }

            if (!empty($perusahaanDaily) || !empty($perusahaanMonthly)) {
                $groupedCorp = [];
                foreach ($perusahaanDaily as $pr) {
                    $grp = strtoupper(trim($pr['nama_group'] ?? 'Default'));
                    $groupedCorp[$grp]['hari'][] = $pr;
                }
                foreach ($perusahaanMonthly as $pr) {
                    $grp = strtoupper(trim($pr['nama_group'] ?? 'Default'));
                    $groupedCorp[$grp]['bulan'][] = $pr;
                }
                foreach ($groupedCorp as $grp => $byUnit) {
                    $priceKnowledge .= "=== DAFTAR HARGA SEWA PERUSAHAAN / KANTOR — CORE {$grp} ===\n";
                    foreach ($byUnit['hari'] ?? [] as $t) {
                        $priceKnowledge .= $formatTierLine($t, 'hari');
                    }
                    foreach ($byUnit['bulan'] ?? [] as $t) {
                        $priceKnowledge .= $formatTierLine($t, 'bulan');
                    }
                    $priceKnowledge .= "\n";
                }
            }

            $priceKnowledge .= "ATURAN PENTING HARGA SEWA:\n"
                . "0. Untuk penyewa PRIBADI, WAJIB gunakan daftar HARGA SEWA PRIBADI (HARIAN). Untuk penyewa PERUSAHAAN/KANTOR, gunakan daftar HARGA SEWA PERUSAHAAN / KANTOR (perhatikan satuan /hari vs /bulan).\n"
                . "1. Jika pelanggan menanyakan laptop i3, WAJIB BERIKAN & GUNAKAN DAFTAR HARGA LAPTOP CORE I3.\n"
                . "2. Jika pelanggan menanyakan laptop i5, WAJIB BERIKAN & GUNAKAN DAFTAR HARGA LAPTOP CORE I5.\n"
                . "3. Jika pelanggan menanyakan laptop secara umum tanpa menyebutkan prosesor, sebutkan pilihan harga Core i3 dan Core i5 secara jelas atau tanyakan butuh prosesor i3 atau i5.\n"
                . "4. Cara menghitung JUMLAH HARI & TOTAL BIAYA agar SAMA PERSIS dengan form rental-public & invoice:\n"
                . "   a. Jika pelanggan menyebut rentang tanggal (mis. 'dari tanggal 27 Nov s.d. 3 Des'), jumlah hari sewa di sistem & invoice dihitung dari selisih tanggal (tanggal_selesai - tanggal_mulai), BUKAN inklusif (+1). Contoh: 27 Nov s.d. 3 Des = 6 hari (bukan 7 hari). Jika ingin 7 hari penuh, tanggal kembali adalah 4 Des.\n"
                . "   b. Cari range hari yang cocok pada grup prosesor yang diminta (i3 / i5) dan jenis penyewa yang sesuai.\n"
                . "   c. Hitung biaya sewa: harga/hari × jumlah hari.\n"
                . "   d. Tambahkan DEPOSIT Rp700.000 (standar, refundable/dikembalikan saat laptop kembali dalam kondisi baik).\n"
                . "   e. Tambahkan ongkir jika diantar sesuai tabel [ONGKOS_KIRIM] berdasarkan jarak pengiriman (Antar saja atau Antar & jemput). Ambil sendiri di toko = GRATIS (tanpa biaya). JANGAN mengutip tarif bernilai 0 / yang belum ada di tabel.\n"
                . "   TOTAL = biaya sewa + deposit Rp700.000 + ongkir (jika ada)\n"
                . "5. PENTING - KETENTUAN DEPOSIT & JAMINAN DOKUMEN:\n"
                . "   - Opsi Standar (UTAMA): Deposit Rp700.000 + jaminan 2 jenis dokumen fisik asli (DOKUMEN ASLI WAJIB DITAHAN selama masa sewa).\n"
                . "   - Daftar Dokumen Sah: KTP, Buku Nikah (wajib 2 buku asli sepasang suami-istri), Ijazah asli (SMA/SMK/D3/S1/S2/S3), Akte Lahir, BPKB motor/mobil, STNK motor/mobil (pajak wajib masih HIDUP/valid — STNK pajak mati DITOLAK, minta dokumen pengganti).\n"
                . "   - EVALUASI DOKUMEN CERDAS: Untuk Opsi Standar (Deposit Rp700.000), syarat cukup 2 dokumen sah; jika sudah ada 2 dokumen sah, langsung terima dan abaikan KK/NPWP dengan sopan. Namun untuk Opsi Tanpa Deposit, WAJIB 4 dokumen fisik asli; dilarang meloloskan sewa tanpa deposit jika dokumen kurang dari 4!\n"
                . "   - Syarat Buku Nikah: Wajib sepasang (2 buku asli). Jika hanya ada 1 buku nikah, dinyatakan belum lengkap dan minta dokumen fisik sah pengganti.\n"
                . "   - KUNCI DEPOSIT STANDAR Rp700.000: JANGAN PERNAH menyebut/menawarkan deposit Rp2.500.000 saat pelanggan sedang membahas dokumen jaminan atau saat pelanggan bilang tidak punya STNK/BPKB. Selama pelanggan membahas dokumen jaminan, depositnya selalu Rp700.000.\n"
                . "   - Opsi Tanpa Deposit: Jika pelanggan keberatan dengan deposit Rp700.000, BISA TANPA DEPOSIT dengan menyerahkan jaminan 4 jenis dokumen fisik asli (DOKUMEN ASLI WAJIB DITAHAN selama masa sewa).\n"
                . "   - Opsi Tanpa Dokumen Jaminan: HANYA jika pelanggan secara eksplisit menyatakan 'tidak punya dokumen sama sekali' atau menolak serahkan dokumen fisik, BISA TANPA DOKUMEN dengan deposit uang Rp2.500.000 (refundable).\n"
                . "   - WAJIB BILANG JAMINAN DITAHAN: Setiap kali bot menyebutkan jaminan dokumen kepada pelanggan, bot WAJIB SELALU MENJELASKAN bahwa dokumen fisik jaminan asli tersebut WAJIB DITAHAN selama masa sewa dan baru dikembalikan utuh setelah laptop dikembalikan.\n"
                . "6. Pembayaran biaya sewa TIDAK BOLEH memotong/menggunakan uang deposit. Deposit adalah jaminan terpisah yang dikembalikan di akhir.";

            $out[] = $priceKnowledge;
        }
    } catch (Exception $e) {
        logIt("WARN mas_harga pricing error: ".$e->getMessage());
    }

    // Tabel ongkos kirim resmi dari ci_erp_constants (https://istanakomputer.com/HRIS/erp/biaya-kirim)
    try {
        $ongkirRows = getOngkirRanges($pdo);
        if ($ongkirRows) {
            $ongkirKnowledge = "[ONGKOS_KIRIM] Daftar Tarif Ongkir berdasarkan Jarak Pengiriman (data master resmi https://istanakomputer.com/HRIS/erp/biaya-kirim):\n";
            $pribadiRows = [];
            $perusahaanRows = [];
            $umumRows = [];
            foreach ($ongkirRows as $ok) {
                $jp = strtolower(trim($ok['jenis_penyewa'] ?? 'semua'));
                if ($jp === 'perusahaan') {
                    $perusahaanRows[] = $ok;
                } elseif ($jp === 'pribadi') {
                    $pribadiRows[] = $ok;
                } else {
                    $umumRows[] = $ok;
                }
            }

            if (!empty($pribadiRows)) {
                // ongkirBarisPengetahuan() melewati baris bernilai 0 (tidak boleh dikutip).
                $bagianPribadi = '';
                foreach ($pribadiRows as $ok) { $bagianPribadi .= ongkirBarisPengetahuan($ok); }
                if ($bagianPribadi !== '') {
                    $ongkirKnowledge .= "Tarif Pengiriman Sewa Pribadi:\n" . $bagianPribadi;
                }
            }
            if (!empty($perusahaanRows)) {
                $bagianPerusahaan = '';
                foreach ($perusahaanRows as $ok) { $bagianPerusahaan .= ongkirBarisPengetahuan($ok); }
                if ($bagianPerusahaan !== '') {
                    $ongkirKnowledge .= "Tarif Pengiriman Sewa Perusahaan / Kantor:\n" . $bagianPerusahaan;
                } else {
                    $ongkirKnowledge .= "Tarif Pengiriman Sewa Perusahaan / Kantor: BELUM ADA tarif yang terisi di menu Biaya Kirim — JANGAN menyebut angka apa pun; sampaikan tarifnya akan dikonfirmasi admin.\n";
                }
            }
            if (!empty($umumRows)) {
                $bagianUmum = '';
                foreach ($umumRows as $ok) { $bagianUmum .= ongkirBarisPengetahuan($ok); }
                if ($bagianUmum !== '') {
                    $ongkirKnowledge .= "Tarif Pengiriman Umum:\n" . $bagianUmum;
                }
            }

            // Ambang km & batas jangkauan dibaca dari menu Biaya Kirim (bukan angka keras).
            $__ambangKb  = ambangJarakOngkir($pdo);
            $__ketentuan = '';
            foreach ($__ambangKb['batas'] as $__i => $__b) {
                if ($__i === 0) continue;
                $__teks = rentangOngkirTeks($__ambangKb['rentang'][$__i] ?? []);
                if ($__teks === '') continue;
                $__ketentuan .= ($__i === 1)
                    ? "5. Untuk lokasi dengan jarak {$__teks}, berlaku MINIMAL MASA SEWA 2 MINGGU (jika masa sewa kurang dari 2 minggu pengantaran belum bisa dilayani; tawarkan ALTERNATIF ambil langsung di toko kami di Gang Kumpi, Makasar, Jakarta Timur — Gratis ongkir).\n"
                    : "6. Untuk lokasi dengan jarak {$__teks}, berlaku MINIMAL MASA SEWA 1 BULAN (jika masa sewa kurang dari 1 bulan pengantaran belum bisa dilayani; tawarkan ALTERNATIF ambil langsung di toko kami di Gang Kumpi, Makasar, Jakarta Timur — Gratis ongkir).\n";
            }

            $ongkirKnowledge .= "KETENTUAN PENGANTARAN LAPTOP (FINAL & WAJIB DIIKUTI):\n"
                . "1. Titik pusat lokasi toko kami: Gang Kumpi, Makasar, Jakarta Timur.\n"
                . "2. Pengantaran laptop tersedia untuk lokasi pelanggan dengan jarak sampai " . angkaKm($__ambangKb['batas'][0] ?? 20) . " km dari Gang Kumpi, Makasar, Jakarta Timur, TANPA MINIMAL MASA SEWA.\n"
                . "3. Jika pelanggan membagikan lokasi/alamat, konfirmasi terlebih dahulu jarak lokasi tersebut dari Gang Kumpi, Makasar untuk menentukan apakah pengantaran dapat dilakukan sesuai ketentuan minimal masa sewa.\n"
                . "3b. Pembulatan jarak untuk memilih tier ongkir: jarak dibulatkan KE BAWAH ke bilangan bulat km lebih dulu (20,9 km dihitung 20 km = tier 1-20 km; 21,0-21,9 km = tier 21-28 km; 35,9 km masih tier 29-35 km; mulai 36 km barulah di luar jangkauan). Jarak yang disebut/dituliskan ke pelanggan tetap 1 desimal (mis. 20,9 km).\n"
                . "4. Biaya pengantaran/ongkir dihitung terpisah dari biaya sewa laptop (mengikuti tabel tarif resmi [ONGKOS_KIRIM] di atas). Tarif yang bernilai 0 / tidak ada di tabel TIDAK BOLEH dikutip ke pelanggan.\n"
                . $__ketentuan
                . "7. Untuk lokasi dengan jarak lebih dari " . angkaKm($__ambangKb['maks_pribadi']) . " km: pengantaran sewa PRIBADI *belum bisa kami layani* karena di luar jangkauan operasional pengantaran kami — sampaikan terus terang permohonan maaf dan TAWARKAN opsi ambil langsung di toko kami di Gang Kumpi, Makasar, Jakarta Timur (Gratis ongkir/Rp0). JANGAN mengatakan pengantaran 'bisa dicek / dikonfirmasi / dikoordinasikan ke tim admin'. Untuk sewa PERUSAHAAN / KANTOR pengantaran masih dilayani sampai " . angkaKm($__ambangKb['maks_perusahaan']) . " km; untuk rentang yang belum ada tarifnya di [ONGKOS_KIRIM], sampaikan bahwa tarifnya akan dikonfirmasi admin TANPA menyebut angka apa pun.\n"
                . "8. JANGAN PERNAH menulis tarif bernilai 0 ('Rp0') dalam balasan. Tarif 0 berarti belum diisi di menu Biaya Kirim: sampaikan tarifnya akan dikonfirmasi admin.\n"
                . "9. 'Antar saja' adalah pengiriman satu arah ke lokasi saat mulai sewa.\n"
                . "10. 'Antar & jemput' adalah pengiriman bolak-balik (diantar saat sewa mulai dan dijemput saat masa sewa selesai).\n";
            $out[] = $ongkirKnowledge;
        }
    } catch (Exception $e) {
        logIt("WARN ongkir knowledge error: " . $e->getMessage());
    }

    // Jaminan dikelola sepenuhnya dari tabel ai_knowledge — tidak perlu query ci_erp_constants

    // Daftar diskon aktif dari ci_rental_discounts (dikelola di https://istanakomputer.com/HRIS/erp/diskon)
    try {
        $today = date('Y-m-d');
        $stmt  = $pdo->prepare(
            "SELECT name, type, value, min_sewa, max_diskon, expired_date, keterangan
             FROM ci_rental_discounts
             WHERE status = 'aktif' AND (expired_date IS NULL OR expired_date >= ?)
             ORDER BY discount_id DESC"
        );
        $stmt->execute([$today]);
        $discRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($discRows) {
            $discKnowledge = "[DISKON] Promo/diskon rental yang SEDANG AKTIF saat ini (data master resmi https://istanakomputer.com/HRIS/erp/diskon):\n";
            foreach ($discRows as $d) {
                $nilai = ($d['type'] === 'persen')
                    ? number_format((float)$d['value'], 0, ',', '.') . '%'
                    : 'Rp' . number_format((float)$d['value'], 0, ',', '.');

                $line = "- {$d['name']}: potongan {$nilai}";
                if ((float)($d['min_sewa'] ?? 0) > 0) {
                    $line .= ", minimal sewa Rp" . number_format((float)$d['min_sewa'], 0, ',', '.');
                }
                if ($d['type'] === 'persen' && (float)($d['max_diskon'] ?? 0) > 0) {
                    $line .= ", maksimal potongan Rp" . number_format((float)$d['max_diskon'], 0, ',', '.');
                }
                if (!empty($d['expired_date'])) {
                    $line .= ", berlaku sampai " . date('d M Y', strtotime($d['expired_date']));
                }
                if (!empty($d['keterangan'])) {
                    $line .= ". Syarat/keterangan: " . $d['keterangan'];
                }
                $discKnowledge .= $line . "\n";
            }
            $discKnowledge .= "\nATURAN DISKON:\n"
                . "1. Jika pelanggan bertanya soal diskon/promo, WAJIB sebutkan daftar diskon aktif di atas apa adanya (jangan mengarang nama/nilai diskon lain).\n"
                . "2. Terapkan diskon HANYA jika syarat minimal sewa terpenuhi; jika tidak terpenuhi, jelaskan berapa kekurangannya agar diskon berlaku.\n"
                . "3. Diskon tipe persen dipotong dari total biaya sewa (bukan dari deposit/ongkir), lalu dibatasi maksimal potongan jika ada.\n"
                . "4. Jika tidak ada diskon aktif dalam daftar di atas, katakan dengan jujur bahwa saat ini belum ada promo yang berjalan.\n";
            $out[] = $discKnowledge;
        }
    } catch (Exception $e) {
        logIt("WARN diskon knowledge error: " . $e->getMessage());
    }

    return $out;
}

function resolveShortenedUrl($url) {
    if (filter_var($url, FILTER_VALIDATE_URL) === false) {
        return $url;
    }
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HEADER         => true,
        CURLOPT_NOBODY         => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT        => 6,
        CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0
    ]);
    curl_exec($ch);
    $finalUrl = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    curl_close($ch);
    return $finalUrl ?: $url;
}

/**
 * Tempelkan ALAMAT RESMI + TAUTAN PETA ke balasan saat pelanggan menanyakan alamat/lokasi.
 *
 * Sebab: keluhan pemilik 14 Okt 2026 — saat pelanggan bertanya alamat / minta dibagikan
 * lokasi, balasan bot tidak memuat peta. Aturan alamat sudah ada di $system, tetapi model
 * bisa lupa menuliskannya; di sini peta ditempelkan oleh KODE sehingga pasti ikut terkirim.
 *
 * Kenapa TAUTAN, bukan pesan lokasi (latitude/longitude): jembatan WA kita tidak punya rute
 * kirim lokasi (bridge.py hanya /api/send-message, /api/v2/send-link, /api/v2/send-button,
 * /api/send-image) dan WAHA yang dipakai adalah edisi CORE yang tidak mengenal
 * /api/sendLocation (diperiksa 14 Okt 2026: GET /api/sendLocation -> 404, sedangkan
 * /api/sendText -> 400, jadi rutenya memang tidak ada). Permintaan peta karena itu dipenuhi
 * sebagai tautan Google Maps yang bisa diklik pelanggan.
 *
 * Mengembalikan $balasan apa adanya bila pelanggan tidak menanyakan alamat/lokasi, atau bila
 * balasan sudah memuat alamat + peta (supaya tidak digandakan).
 */
function waLampiranAlamatPeta(string $teksPelanggan, string $balasan): string {
    $teksPelanggan = trim($teksPelanggan);
    $balasan       = (string) $balasan;
    if ($teksPelanggan === '' || trim($balasan) === '') {
        return $balasan;
    }

    // 1. Pelanggan yang SEDANG mengirim alamat/lokasi sendiri punya alurnya sendiri
    //    (geocode + ongkir) — jangan ditempeli alamat toko. Penanda "lokasi sedang
    //    diproses" dulu adalah penanda di dalam TEKS pelanggan
    //    ([LOKASI_TIDAK_TERBACA]); sekarang statusnya dibawa lewat
    //    $GLOBALS['_bot_wa_lokasi_aktif'] supaya isi pesan pelanggan tidak diubah.
    if (!empty($GLOBALS['_bot_wa_lokasi_aktif'])
        || preg_match('/(?:google\.com\/maps|maps\.app\.goo\.gl|goo\.gl\/maps|maps\.google\.com)/i', $teksPelanggan)
        || preg_match('/\blokasi\b[^\n]{0,15}\b(?:saya|aku|gue|gw|kami|rumah|kos)\b/iu', $teksPelanggan)) {
        return $balasan;
    }

    // 2. Hanya untuk pertanyaan tentang alamat/lokasi/peta TOKO KAMI.
    //    Bentuk berimbuhan ("alamatnya", "lokasinya", "petanya") ikut dikenali —
    //    "minta alamatnya kak" adalah kalimat yang benar-benar dipakai pelanggan.
    $polaTanya = '/\balamat(?:\s*nya)?\s*[?.!]'
        . '|\b(?:minta|mohon|kasih|beri|bagikan|share|kirim|info|infokan|tahu|tau|tanya|tanyakan)\b[^\n]{0,30}\b(?:alamat|lokasi|peta|maps)(?:\s*nya)?\b'
        . '|\b(?:dimana|di\s*mana|mana)\b[^\n]{0,20}\b(?:alamat|lokasi|toko|kantor|gudang|peta|maps)(?:\s*nya)?\b'
        . '|\b(?:alamat|lokasi|peta|maps|toko|kantor|gudang)(?:\s*nya)?\b[^\n]{0,15}\b(?:dimana|di\s*mana|mana|dong)\b'
        . '|\balamat(?:\s*nya)?\b[^\n]{0,25}\b(?:pengembalian|pengambilan|gudang|kantor|toko|ambil|istana)\b'
        . '|\b(?:lokasi|alamat|peta|maps)(?:\s*nya)?\b[^\n]{0,20}\b(?:pengembalian|pengambilan)\b'
        . '|\b(?:share|bagikan|kirim|minta|kasih)\b[^\n]{0,15}\blokasi(?:\s*nya)?\b'
        . '|\b(?:titik|patokan|posisi)\s*(?:pickup|pick\s*up|jemput|ambil|pengambilan|pengembalian)\b'
        . '|\b(?:peta|maps|pickup|pick\s*up|share\s*loc(?:ation)?)\b'
        . '|\blokasi(?:\s*nya)?\s*(?:toko|kantor|gudang|pengembalian|pengambilan|ambil|istana)\b/iu';
    if (!preg_match($polaTanya, $teksPelanggan)) {
        return $balasan;
    }

    // Data resmi — disamakan dengan aturan alamat di $system (jangan diubah).
    $nama        = 'Istana Komputer';
    $alamat      = 'Jl. Bukti, Gang Kumpi 29 B, RT 11/01, Makasar, Kec. Makasar, Kota Jakarta Timur, DKI Jakarta 13570';
    $peta        = 'https://www.google.com/maps/search/?api=1&query=Jl.%20Bukti%20Gang%20Kumpi%2029B%2C%20Makasar%2C%20Jakarta%20Timur';
    $petaPemilik = 'https://share.google/SnBBLU9pZSnsuVlaU';

    $sudahAlamat = (stripos($balasan, 'Gang Kumpi') !== false);
    $sudahPeta   = (stripos($balasan, 'google.com/maps/search') !== false)
        || (stripos($balasan, $petaPemilik) !== false);
    if ($sudahAlamat && $sudahPeta) {
        return $balasan;   // sudah lengkap — jangan digandakan
    }

    $tambahan = "\n\n";
    if (!$sudahAlamat) {
        $tambahan .= "📍 *{$nama}*\n{$alamat}\n";
    }
    if (!$sudahPeta) {
        $tambahan .= "🗺️ Peta lokasi (bisa langsung diklik): {$peta}\n";
        $tambahan .= "📌 Tautan peta dari pemilik: {$petaPemilik}";
    }

    return rtrim($balasan) . $tambahan;
}

function parseLocation($data) {
    // Normalisasi pasangan koordinat. WAHA (CORE/NOWEB) mengirim angka sebagai
    // STRING ("-6.1918039") dan bisa null/kosong saat payload terpotong.
    // Koordinat kosong TIDAK BOLEH lolos menjadi (0,0): dulu itu berujung jarak
    // "0 km" ke pelanggan (bukti 15 Okt 2026 12:13:57 nomor 628136548995).
    $pasangan = function ($lat, $lng, $nama = '', $sumber = '') {
        if ($lat === null || $lng === null || $lat === '' || $lng === '') return null;
        if (!is_numeric($lat) || !is_numeric($lng)) return null;
        $la = (float) $lat; $ln = (float) $lng;
        if ($la == 0.0 && $ln == 0.0) return null;              // 0,0 = koordinat kosong
        if (abs($la) > 90.0 || abs($ln) > 180.0) return null;   // di luar rentang bumi
        return array('lat' => $la, 'lng' => $ln, 'name' => (string) $nama, 'sumber' => $sumber);
    };

    // 0. Koordinat di ROOT payload (WAHA: latitude/longitude, angka berbentuk teks).
    $k = $pasangan(
        $data['latitude'] ?? $data['lat'] ?? $data['loc_lat'] ?? null,
        $data['longitude'] ?? $data['lng'] ?? $data['lon'] ?? $data['loc_lng'] ?? null,
        $data['name'] ?? $data['address'] ?? $data['description'] ?? '',
        'root_payload'
    );
    if ($k) return $k;

    // 1. Objek "location" — bentuk resmi webhook WAHA:
    //    {lat, lng, name, address, description, url} (lihat WAHA extractWALocation).
    if (!empty($data['location'])) {
        $loc = $data['location'];
        if (is_array($loc)) {
            $k = $pasangan(
                $loc['latitude'] ?? $loc['lat'] ?? $loc['degreesLatitude'] ?? null,
                $loc['longitude'] ?? $loc['lng'] ?? $loc['lon'] ?? $loc['degreesLongitude'] ?? null,
                $loc['name'] ?? $loc['address'] ?? $loc['description'] ?? '',
                'location'
            );
            if ($k) return $k;
        } elseif (is_string($loc) && trim($loc) !== '') {
            $k = koordinatDariTeksMentah($loc);          // "##lat#lng" / "lat,lng" / tautan peta
            if ($k) { $k['sumber'] = 'location_teks'; return $k; }
        }
    }

    // 1b. Bentuk MENTAH Baileys, kalau jembatan pernah meneruskan _data apa adanya
    //     (WAHA mengambil koordinat dari locationMessage/liveLocationMessage).
    $raw = is_array($data['_data'] ?? null) ? $data['_data'] : array();
    if ($raw) {
        $pesan = is_array($raw['message'] ?? null) ? $raw['message'] : array();
        foreach (array('locationMessage', 'liveLocationMessage') as $kt) {
            if (!empty($pesan[$kt]) && is_array($pesan[$kt])) {
                $lm = $pesan[$kt];
                $k  = $pasangan(
                    $lm['degreesLatitude'] ?? null,
                    $lm['degreesLongitude'] ?? null,
                    $lm['name'] ?? $lm['address'] ?? $lm['comment'] ?? '',
                    '_data.' . $kt
                );
                if ($k) return $k;
            }
        }
        if (!empty($raw['location']) && is_array($raw['location'])) {
            $k = $pasangan($raw['location']['latitude'] ?? null, $raw['location']['longitude'] ?? null, '', '_data.location');
            if ($k) return $k;
        }
    }

    // 2. Koordinat dikirim di dalam TEKS pesan: bentuk jembatan kita "##lat#lng",
    //    tautan peta google.com/maps?q=…, geo:lat,lng, atau tautan pendek
    //    maps.app.goo.gl (diikuti redirect-nya). Isi pesan TIDAK diubah di sini.
    $msg = '';
    foreach (array('message', 'caption', 'body') as $kolom) {
        if (isset($data[$kolom]) && is_string($data[$kolom]) && trim($data[$kolom]) !== '') {
            $msg = $data[$kolom];
            break;
        }
    }
    if ($msg !== '') {
        $k = koordinatDariTeksMentah($msg);
        if ($k) { $k['sumber'] = $k['sumber'] ?? 'teks_pesan'; return $k; }
        if (tautanPetaPertama($msg) !== '') {
            $k = koordinatDariTautanPeta($msg);
            if ($k) return $k;
        }
    }

    return null;
}

/**
 * Periksa + rapikan pasangan koordinat (tolak kosong, 0,0, dan di luar rentang).
 * Urutan terbalik (lng,lat) ditukar sendiri karena sebagian tautan memakai
 * urutan itu.
 */
function normKoordinat($lat, $lng, $sumber = '') {
    if (!is_numeric($lat) || !is_numeric($lng)) return null;
    $la = (float) $lat; $ln = (float) $lng;
    if ($la == 0.0 && $ln == 0.0) return null;
    if (abs($la) <= 90.0 && abs($ln) <= 180.0) return array('lat' => $la, 'lng' => $ln, 'name' => '', 'sumber' => $sumber);
    if (abs($ln) <= 90.0 && abs($la) <= 180.0) return array('lat' => $ln, 'lng' => $la, 'name' => '', 'sumber' => $sumber);
    return null;
}

/**
 * Koordinat dari TEKS pendek: "##lat#lng" (bentuk jembatan WA kita), "lat,lng",
 * "geo:lat,lng", "titik saya -6.2411859, 106.893498", atau pola tautan Google Maps.
 *
 * Catatan penting (perbaikan 15 Okt 2026): pola hash lama mewajibkan 4 angka
 * desimal ("-?\d+\.\d{4,}") sehingga share-location berpresisi pendek gagal
 * dibaca; sekarang presisi berapa pun diterima.
 */
function koordinatDariTeksMentah($teks) {
    $teks = trim((string) $teks);
    if ($teks === '') return null;

    $angka = '(-?\d{1,3}\.\d+)';

    // ##lat#lng  (body lokasi yang dibangun jembatan WA dari payload WAHA)
    if (preg_match('/^#*\s*' . $angka . '\s*#\s*' . $angka . '\s*$/u', $teks, $m)) {
        return normKoordinat($m[1], $m[2], 'bridge_hash');
    }
    // geo:lat,lng  atau  "lat, lng"
    if (preg_match('/^(?:geo:)?\s*' . $angka . '\s*[,;]\s*' . $angka . '\s*$/iu', $teks, $m)) {
        return normKoordinat($m[1], $m[2], 'latlng');
    }
    // Di dalam kalimat: butuh minimal 4 angka desimal supaya nomor rumah / jumlah
    // barang tidak salah dibaca sebagai koordinat.
    if (preg_match('/(-?\d{1,3}\.\d{4,})\s*[,;]\s*(-?\d{1,3}\.\d{4,})/', $teks, $m)) {
        return normKoordinat($m[1], $m[2], 'latlng_teks');
    }
    // Pola tautan Google Maps (q=, ll=, /@, !3d!4d, center=, daddr=).
    $nama = '';
    $k = koordinatDariTeksMaps($teks, $nama);
    if ($k) { $k['sumber'] = 'pola_tautan'; return $k; }

    return null;
}

/**
 * Cari pasangan koordinat di dalam URL atau isi halaman Google Maps.
 * $namaTempat diisi (by reference) bila yang ditemukan hanya nama tempat —
 * nama itu dipakai untuk geocoding sebagai cadangan.
 */
function koordinatDariTeksMaps($teks, &$namaTempat = '') {
    $teks = (string) $teks;
    if ($teks === '') return null;

    $pola = array(
        '~[?&](?:q|query|ll|center|daddr|sll|destination)=(-?\d{1,3}\.\d+)(?:%2C|,|%2c)(-?\d{1,3}\.\d+)~i',
        '~@(-?\d{1,3}\.\d+),(-?\d{1,3}\.\d+)~',
        '~!3d(-?\d{1,3}\.\d+)!4d(-?\d{1,3}\.\d+)~i',
        '~"latitude"\s*:\s*(-?\d{1,3}\.\d+)[^}]{0,120}?"longitude"\s*:\s*(-?\d{1,3}\.\d+)~i',
        '~\[(-?\d{1,3}\.\d{4,}),(-?\d{1,3}\.\d{4,})\]~',
    );
    foreach ($pola as $p) {
        if (preg_match($p, $teks, $m)) {
            $k = normKoordinat($m[1], $m[2], 'pola_tautan');
            if ($k) { $namaTempat = ''; return $k; }
        }
    }

    // Tidak ada koordinat → ambil NAMA TEMPAT dari tautan supaya masih bisa
    // di-geocode ("/maps/place/<nama>/" atau "?q=<nama>").
    if (preg_match('~/maps/place/([^/@?]+)~i', $teks, $m)) {
        $namaTempat = trim(urldecode(str_replace('+', ' ', $m[1])));
    } elseif (preg_match('~[?&](?:q|query)=([^&]+)~i', $teks, $m)) {
        $isi = trim(urldecode(str_replace('+', ' ', $m[1])));
        if ($isi !== '' && !preg_match('~^-?\d+(?:\.\d+)?\s*,\s*-?\d+(?:\.\d+)?$~', $isi)) {
            $namaTempat = $isi;
        }
    }
    return null;
}

/** Ambil URL peta pertama dari sebuah teks (diperbaiki: skema https:// disertakan). */
function tautanPetaPertama($teks) {
    $teks = (string) $teks;
    if (!preg_match('~(?:https?://)?(?:www\.)?(?:maps\.app\.goo\.gl|goo\.gl/maps|maps\.google\.[a-z.]+|google\.[a-z.]+/maps)[^\s<>"\']*~i', $teks, $m)) {
        return '';
    }
    $url = rtrim($m[0], '.,;:)');
    if (!preg_match('~^https?://~i', $url)) {
        // Tanpa skema, filter_var(FILTER_VALIDATE_URL) GAGAL sehingga tautan tidak
        // pernah diikuti — inilah sebab tautan peta pelanggan tidak terbaca.
        $url = 'https://' . $url;
    }
    return $url;
}

/**
 * Koordinat dari tautan peta yang dikirim sebagai TEKS.
 *
 * Alur: ikuti redirect tautan (maps.app.goo.gl) → cari koordinat di URL akhir,
 * lalu di isi halaman (Google menaruh koordinat di HTML-nya). Bila hanya nama
 * tempat yang didapat, nama itu di-geocode. Mengembalikan null bila tidak ada
 * yang bisa dipakai — pemanggil tidak boleh menganggapnya (0,0).
 */
function koordinatDariTautanPeta($teks) {
    $url = tautanPetaPertama($teks);
    if ($url === '') return null;

    $finalUrl = $url;
    $body     = '';
    try {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER  => true,
            CURLOPT_FOLLOWLOCATION  => true,
            CURLOPT_MAXREDIRS       => 5,
            CURLOPT_TIMEOUT         => 6,
            CURLOPT_CONNECTTIMEOUT  => 3,
            CURLOPT_USERAGENT       => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0 Safari/537.36',
            CURLOPT_SSL_VERIFYPEER  => false,
            CURLOPT_SSL_VERIFYHOST  => 0,
            CURLOPT_ACCEPT_ENCODING => '',
        ]);
        $body     = (string) curl_exec($ch);
        $finalUrl = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
        curl_close($ch);
    } catch (\Throwable $e) {
        logIt("TAUTAN PETA: gagal mengikuti redirect: " . $e->getMessage());
    }
    if (strlen($body) > 400000) {
        $body = substr($body, 0, 400000);
    }

    // Fase 1 — koordinat yang BENAR-BENAR tertulis di tautan (URL akhir / URL pendek).
    // Paling akurat: Google menuliskannya sebagai @lat,lng, !3d!4d, q=lat,lng.
    $nama = '';
    foreach (array($finalUrl, $url) as $sumber) {
        $k = koordinatDariTeksMaps($sumber, $nama);
        if ($k) {
            $k['sumber'] = 'tautan_peta';
            logIt("TAUTAN PETA: '$url' -> lat={$k['lat']} lng={$k['lng']} (url akhir=" . substr($finalUrl, 0, 140) . ")");
            return $k;
        }
    }

    // Fase 2 — NAMA TEMPAT dari tautan (/maps/place/<nama>/) di-geocode.
    // Didahulukan atas koordinat di dalam HTML halaman: koordinat itu sering hanya
    // pusat tampilan peta Google, bukan titik tempat yang dimaksud. Bukti 15 Okt
    // 2026 (628136548995): koordinat dari HTML = 10,7 km, sedangkan titik
    // apartemen yang disebut di tautan sebenarnya 19,6 km.
    if ($nama !== '') {
        $geo = geocodeAddress($nama);
        if ($geo) {
            logIt("TAUTAN PETA: nama tempat '$nama' di-geocode -> lat={$geo['lat']} lng={$geo['lng']} (akurasi=" . ($geo['akurasi'] ?? '') . ")");
            return array('lat' => (float) $geo['lat'], 'lng' => (float) $geo['lng'], 'name' => $nama, 'sumber' => 'tautan_peta_geocode');
        }
    }

    // Fase 3 — cadangan terakhir: koordinat yang ada di dalam isi halaman.
    // DUA syarat keras (bug 8 Des 2026, nomor 6287828812179):
    //   a) HANYA dipakai kalau tautan tidak menyebut nama tempat. Kalau nama ada dan
    //      geocode gagal, angka di halaman Google hanyalah pusat tampilan peta /
    //      POI lain — dulu ini menghasilkan jarak 20.241 km untuk alamat Cengkareng.
    //   b) Titiknya wajib masuk akal (Indonesia + dekat toko). Di luar itu -> null,
    //      supaya bot minta share location, bukan mengarang jarak.
    if ($nama === '') {
        $namaBody = '';
        $k = koordinatDariTeksMaps($body, $namaBody);
        if ($k && koordinatHalamanMasukAkal($k['lat'], $k['lng'])) {
            $k['sumber'] = 'tautan_peta_halaman';
            logIt("TAUTAN PETA (cadangan dari isi halaman): '$url' -> lat={$k['lat']} lng={$k['lng']}");
            return $k;
        }
        if ($k) {
            logIt("TAUTAN PETA: koordinat halaman DITOLAK (di luar wilayah wajar): lat={$k['lat']} lng={$k['lng']}");
        }
    }

    logIt("TAUTAN PETA: tidak terbaca ($url) — teks pelanggan dipertahankan, bot minta alamat lengkap");
    return null;
}

/**
 * Wajar-tidaknya koordinat yang dipungut dari ISI HALAMAN Google Maps.
 * Koordinat halaman tidak bisa dipercaya (pusat peta/POI lain), jadi hanya diterima
 * bila masih di Indonesia dan tidak lebih dari 200 km dari toko — di luar itu jarak
 * yang dilaporkan ke pelanggan pasti ngawur (bukti 8 Des 2026: 20.241 km).
 */
function koordinatHalamanMasukAkal($lat, $lng) {
    $lat = (float) $lat; $lng = (float) $lng;
    if ($lat < -11.1 || $lat > 6.1 || $lng < 94.9 || $lng > 141.1) return false;
    return hitungJarak(TOKO_LAT, TOKO_LNG, $lat, $lng) <= 200.0;
}

function locationToText($loc) {
    $mapsUrl   = "https://www.google.com/maps?q={$loc['lat']},{$loc['lng']}";
    $name      = !empty($loc['name'])   ? $loc['name']   : '';
    $alamat    = !empty($loc['alamat']) ? $loc['alamat'] : '';
    $detail    = trim("$name - $alamat", ' -');
    // Jarak TEMPUH (OSRM) dari koordinat toko resmi — lihat jarakJalanKeToko().
    $jarak     = jarakJalanKeToko($loc['lat'], $loc['lng']);
    // Teks ini terbaca AI dan bisa dikutip ke pelanggan, jadi angkanya bilangan bulat
    // hasil pembulatan KE BAWAH — sama dengan angka pemilihan tier (20,6 km -> "20 km").
    // Presisi 1 desimal tetap ditulis ke log untuk penelusuran.
    $jarakTeks = jarakTampilTeks($jarak);
    logIt("LOKASI TEKS: jarak presisi=" . number_format($jarak, 1, '.', '') . " km | tampil='{$jarakTeks}'");

    // PDO milik webhook disimpan di $GLOBALS['_bot_wa_pdo']; ambang & tarif dibaca
    // dari menu Biaya Kirim. Kalau tak ada, ambangJarakOngkir() memakai cadangan
    // 20/28/35 sehingga teks ini tetap terisi (bot tidak diam / tidak error).
    $pdoOngkir  = $GLOBALS['_bot_wa_pdo'] ?? ($GLOBALS['pdo'] ?? (isset($pdo) ? $pdo : null));
    $ambang     = ambangJarakOngkir($pdoOngkir);

    $ongkirTeks = "";
    if ($pdoOngkir) {
        // Tarif bernilai 0 tidak pernah ditulis (dulu bisa jadi "Rp0"). Labelnya
        // sengaja netral: teks [Lokasi] ini ikut dibaca gerbang jenis sewa, dan kata
        // "Pribadi"/"Perusahaan" di sini membuat gerbang menjawab sendiri untuk
        // pelanggan (uji produksi 14 Okt 2026: balasan jadi "sewa untuk kebutuhan
        // Pribadi ya" padahal pelanggan baru mengirim titik lokasi).
        $tampil = ongkirInfoTampil(getOngkirByJarak($pdoOngkir, $jarak, 'pribadi'));
        if ($tampil) {
            $bagian = [];
            if ($tampil['antar']  > 0) $bagian[] = "Antar Saja Rp" . number_format($tampil['antar'], 0, ',', '.');
            if ($tampil['jemput'] > 0) $bagian[] = "Antar & Jemput Rp" . number_format($tampil['jemput'], 0, ',', '.');
            $ongkirTeks = " | Ongkir (angka dari menu Biaya Kirim untuk tier jarak ini): " . implode(', ', $bagian);
        }
    }

    $batas = $ambang['batas'];
    // Status antar memakai jarak hasil pembulatan KE BAWAH (aturan Owner 15 Okt 2026):
    // 20,6 km masih "BISA diantar ... tanpa minimal masa sewa" (tier 1-20 km).
    $jarakTier = jarakTierOngkir($jarak);
    if ($jarakTier <= ($batas[0] ?? 20.0)) {
        $statusAntar = "BISA diantar (jarak $jarakTeks dari Gang Kumpi, Makasar, tanpa minimal masa sewa)" . $ongkirTeks;
    } elseif (isset($batas[1]) && $jarakTier <= $batas[1]) {
        $statusAntar = "BISA diantar DENGAN KETENTUAN MINIMAL SEWA 2 MINGGU (jarak $jarakTeks dari Gang Kumpi, Makasar, jika sewa < 2 minggu belum bisa dilayani karena syarat minimal sewa 2 minggu; tawarkan ambil langsung di toko (gratis ongkir) atau sewa minimal 2 minggu)" . $ongkirTeks;
    } elseif ($jarakTier <= $ambang['maks_pribadi']) {
        $statusAntar = "BISA diantar DENGAN KETENTUAN MINIMAL SEWA 1 BULAN (jarak $jarakTeks dari Gang Kumpi, Makasar, jika sewa < 1 bulan belum bisa dilayani karena syarat minimal sewa 1 bulan; tawarkan ambil langsung di toko (gratis ongkir) atau sewa minimal 1 bulan)" . $ongkirTeks;
    } else {
        // Sengaja TIDAK memakai kata jenis sewa (lihat catatan di atas labelya):
        // "sewa rumah tangga" = penyewa perorangan, "sewa badan usaha" = penyewa
        // instansi. Kalimatnya wajib "belum bisa kami layani" — jangan menjanjikan
        // pengecekan/koordinasi tim admin.
        $statusAntar = "Jarak $jarakTeks > " . angkaKm($ambang['maks_pribadi']) . " km dari Gang Kumpi, Makasar: pengantaran untuk sewa rumah tangga/pribadi *belum bisa kami layani* karena di luar jangkauan operasional pengantaran kami — sampaikan permohonan maaf terus terang dan TAWARKAN opsi ambil langsung di toko kami (Gratis ongkir/Rp0); JANGAN menjanjikan pengecekan, konfirmasi, atau koordinasi tim admin. Untuk sewa badan usaha, pengantaran masih dilayani sampai " . angkaKm($ambang['maks_perusahaan']) . " km; untuk rentang yang tarifnya belum ada di daftar [ONGKOS_KIRIM], sampaikan bahwa tarifnya akan dikonfirmasi admin tanpa menyebut angka apa pun." . $ongkirTeks;
    }

    return "[Lokasi: $detail] Koordinat: {$loc['lat']}, {$loc['lng']} | Maps: $mapsUrl | Jarak dari toko: $jarakTeks | Status antar: $statusAntar";
}

/**
 * Jarak TEMPUH (jalan raya) dari toko ke titik pelanggan, dalam km.
 *
 * Sebelumnya jalur ini memakai hitungJarak() = Haversine (garis lurus) dan
 * hasilnya dikirim mentah ke pelanggan. Bukti lapangan 14 Okt 2026 (share
 * location -6.3881001, 106.850884): bot menulis "13.8 km" (tepat sama dengan
 * Haversine), padahal jarak tempuh sebenarnya 17,7 km seperti yang diukur
 * pemilik (~18 km). Selisih ~4 km ini bisa memindahkan pelanggan ke bracket
 * tarif & minimal masa sewa yang salah.
 *
 * Sekarang memakai rute berkendara OSRM — sama seperti form rental publik
 * (RentalPublic::calculateShipping). Bila OSRM gagal/timeout, dipakai
 * Haversine x 1.35 sebagai perkiraan jalan darat (pola yang sama).
 */
function jarakJalanKeToko($lat, $lng) {
    $lat = (float) $lat;
    $lng = (float) $lng;

    // Singgahan jarak: koordinat yang sama sering diukur berulang — dalam satu
    // permintaan pun bisa dua kali (bukti log 14 Okt 12:54:03 & 12:54:04 dst).
    // Tiap pengulangan berarti menunggu OSRM lagi (1-3 detik), jadi hasil yang
    // sudah pernah dihitung dipakai ulang. Hanya hasil OSRM yang BERHASIL yang
    // disimpan; cadangan Haversine tidak, supaya kegagalan sesaat tidak membeku.
    $kunciJarak = 'osrm_' . md5(number_format($lat, 4, '.', '') . ',' . number_format($lng, 4, '.', '') . '_v2');
    static $memoJarak = array();
    if (isset($memoJarak[$kunciJarak])) {
        // Metode ikut disimpan supaya balasan bisa menyebutkan metodenya
        // (satu lokasi = satu angka, dan pelanggan tahu itu rute atau perkiraan).
        $GLOBALS['_jarak_metode'] = $memoJarak[$kunciJarak]['metode'];
        return $memoJarak[$kunciJarak]['km'];
    }
    $jarakTersimpan = botCacheAmbil($kunciJarak, 604800);
    if ($jarakTersimpan !== null) {
        // Isi singgahan: array ['km','metode'] (format baru) atau angka (format lama
        // yang selalu berasal dari OSRM yang berhasil).
        $km     = is_array($jarakTersimpan) ? (float) ($jarakTersimpan['km'] ?? 0) : (float) $jarakTersimpan;
        $metode = is_array($jarakTersimpan) ? (string) ($jarakTersimpan['metode'] ?? 'rute') : 'rute';
        if ($km > 0) {
            logIt("JARAK singgahan ke toko: lat=$lat lng=$lng -> $km km ($metode)");
            $memoJarak[$kunciJarak] = array('km' => $km, 'metode' => $metode);
            $GLOBALS['_jarak_metode'] = $metode;
            return $km;
        }
    }

    try {
        $url = 'https://router.project-osrm.org/route/v1/driving/'
             . TOKO_LNG . ',' . TOKO_LAT . ';' . $lng . ',' . $lat . '?overview=false';
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 4,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_USERAGENT      => 'IskomBotWA/1.0',
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0,
        ]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code === 200 && is_string($body)) {
            $json = json_decode($body, true);
            if (isset($json['routes'][0]['distance']) && (float) $json['routes'][0]['distance'] > 0) {
                $km = round(((float) $json['routes'][0]['distance']) / 1000, 1);
                botCacheSimpan($kunciJarak, array('km' => $km, 'metode' => 'rute'), 604800);   // hasil OSRM yang sah
                $memoJarak[$kunciJarak] = array('km' => $km, 'metode' => 'rute');
                $GLOBALS['_jarak_metode'] = 'rute';
                logIt("JARAK OSRM ke toko: lat=$lat lng=$lng -> $km km (rute berkendara)");
                return $km;
            }
        }
        logIt("JARAK OSRM: tidak ada rute (http=$code) - pakai Haversine x1.35");
    } catch (\Throwable $e) {
        logIt("JARAK OSRM gagal: " . $e->getMessage() . " - pakai Haversine x1.35");
    }

    // Cadangan: garis lurus x1,35 (estimasi jalan darat). Metodenya DICATAT supaya
    // balasan ke pelanggan menyebut bahwa angkanya perkiraan, bukan jarak tempuh
    // rute — dua angka berbeda untuk lokasi yang sama tidak boleh muncul lagi.
    $GLOBALS['_jarak_metode'] = 'estimasi_garis_lurus';
    return round(hitungJarak(TOKO_LAT, TOKO_LNG, $lat, $lng) * 1.35, 1);
}

function hitungJarak($lat1, $lng1, $lat2, $lng2) {
    $R    = 6371;
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a    = sin($dLat/2)*sin($dLat/2) + cos(deg2rad($lat1))*cos(deg2rad($lat2))*sin($dLng/2)*sin($dLng/2);
    return $R * 2 * atan2(sqrt($a), sqrt(1 - $a));
}

function geocodeAddress($address) {
    // Nominatim sangat ketat untuk alamat Indonesia: nomor rumah, kode pos, dan
    // kata "Kota/Kabupaten" sering membuat hasilnya KOSONG, padahal alamat yang
    // lebih sederhana bisa ditemukan (terbukti: "Jalan Raden Saleh, Karang Tengah,
    // Ciledug, Tangerang" ketemu, sedangkan versi lengkap dengan "No. 999" dan
    // "Kota Tangerang, Banten 15157" tidak). Karena itu dicoba bertingkat, dan
    // jumlah percobaan dibatasi supaya webhook tidak menggantung.
    $teksKunci = preg_replace('/\s+/u', ' ', mb_strtolower(trim((string) $address), 'UTF-8'));
    $kunciGeo   = 'geo_'  . md5($teksKunci);
    $kunciGagal = 'geon_' . md5($teksKunci);
    $geoTersimpan = botCacheAmbil($kunciGeo, 604800);
    if (is_array($geoTersimpan) && isset($geoTersimpan['lat'], $geoTersimpan['lng'])) {
        logIt("GEOCODE singgahan: '$address' -> lat={$geoTersimpan['lat']} lng={$geoTersimpan['lng']}");
        return $geoTersimpan;
    }
    // Alamat yang gagal ditahan singkat saja (15 menit): cukup untuk menghentikan
    // pengulangan 10-20 detik dalam satu percakapan, tanpa membekukan gangguan
    // penyedia yang sesaat.
    if (botCacheAmbil($kunciGagal, 900) !== null) {
        logIt("GEOCODE singgahan (gagal, ditahan 15 menit): '$address'");
        return null;
    }

    $kandidat = geocodeCandidates($address);
    if (empty($kandidat)) {
        logIt("GEOCODE: tidak ada kandidat dari '$address'");
        return null;
    }

    // Dicoba bertingkat, tetapi hasilnya TIDAK langsung dipakai: yang dipilih
    // adalah kandidat paling cocok dengan alamat asli pelanggan. Sebelumnya
    // percobaan pertama yang "berhasil" langsung dipakai, sehingga alamat lengkap
    // pun bisa jatuh ke tingkat kota.
    $percobaan = 0;
    $terbaik = null;
    $skorTerbaik = -1;
    // Bug 8 Des 2026 (nomor 6287828812179): batas 3 percobaan hanya menyentuh
    // kandidat yang masih memuat nama tempat usaha ("Kosan Ibu Debby ...") yang
    // tidak pernah ditemukan Nominatim, padahal kandidat ke-4/ke-5 (kelurahan/
    // kecamatan) ADA hasilnya -> geocode gagal, bot memakai koordinat ngawur dari
    // halaman Google, jarak dilaporkan 20.241 km untuk alamat Cengkareng.
    // Sekarang semua kandidat dicoba, dibatasi anggaran waktu agar webhook aman.
    $batasWaktuGeo = microtime(true) + 12.0;
    $maksCoba      = count($kandidat);
    foreach ($kandidat as $q) {
        if ($percobaan >= $maksCoba || microtime(true) > $batasWaktuGeo) break;
        $percobaan++;
        $hasil = geocodeNominatim($q, $address);
        if (!$hasil) continue;
        $skor = (int) ($hasil['skor'] ?? 0);
        $akurasi = (string) ($hasil['akurasi'] ?? 'perkiraan');

        $lebihBaik = ($terbaik === null)
            || ($akurasi === 'alamat' && ($terbaik['akurasi'] ?? '') !== 'alamat')
            || ($akurasi === ($terbaik['akurasi'] ?? '') && $skor > $skorTerbaik);
        if ($lebihBaik) {
            $terbaik = $hasil;
            $skorTerbaik = $skor;
            logIt("GEOCODE kandidat[$percobaan]: akurasi=$akurasi skor=$skor '$q'");
        }
        // Sudah dapat kecocokan tingkat jalan/kelurahan yang kuat -> tidak perlu lanjut.
        if ($akurasi === 'alamat' && $skor >= 10) break;
    }

    // Kecocokan terlalu lemah ditolak. Dulu hasil apa pun yang "pertama ketemu"
    // dipakai, sehingga obrolan biasa bisa jatuh ke desa acak (bukti 15 Okt
    // 13:50:05: "indomart lantai 1" -> "Tema Tana" (NTT), 1965,3 km). Skor 2 =
    // hanya satu kata yang kebetulan cocok.
    if ($terbaik && $skorTerbaik < 4) {
        logIt("GEOCODE ditolak: kecocokan terlalu lemah (skor=$skorTerbaik/batas 4) untuk '$address'");
        $terbaik = null;
    }

    if ($terbaik) {
        logIt("GEOCODE OK [" . $terbaik['sumber'] . "/" . $terbaik['akurasi'] . "/skor=" . $skorTerbaik . "]"
              . " lat={$terbaik['lat']} lng={$terbaik['lng']} nama=" . mb_substr((string) $terbaik['display_name'], 0, 90));
        botCacheSimpan($kunciGeo, $terbaik, 604800);
        return $terbaik;
    }

    // Nominatim habis -> coba Photon (lebih permisif untuk alamat Indonesia).
    // Dicoba beberapa kueri dari yang paling lengkap, bukan hanya yang terakhir:
    // kueri paling sederhana membuang nama jalan/kelurahan sehingga hasilnya
    // hanya tingkat kota (persis kasus 12 Okt: "tangerang selatan, banten"
    // menghasilkan titik sembarang 24,7 km).
    $percobaanPhoton = 0;
    $terbaikPhoton = null;
    $skorPhoton = -1;
    // Sama seperti Nominatim: jangan berhenti di 3 kandidat pertama yang masih
    // memuat nama tempat usaha (lihat catatan bug 8 Des 2026 di atas).
    $batasWaktuPhoton = microtime(true) + 8.0;
    foreach ($kandidat as $q) {
        if ($percobaanPhoton >= $maksCoba || microtime(true) > $batasWaktuPhoton) break;
        $percobaanPhoton++;
        $hasil = geocodePhoton($q, $address);
        if (!$hasil) continue;
        $skor = (int) ($hasil['skor'] ?? 0);
        if ($skor > $skorPhoton) { $terbaikPhoton = $hasil; $skorPhoton = $skor; }
        if (($hasil['akurasi'] ?? '') === 'alamat' && $skor >= 10) break;
    }

    if ($terbaikPhoton && $skorPhoton < 4) {
        logIt("GEOCODE ditolak (photon): kecocokan terlalu lemah (skor=$skorPhoton/batas 4) untuk '$address'");
        $terbaikPhoton = null;
    }

    if ($terbaikPhoton) {
        logIt("GEOCODE OK [" . $terbaikPhoton['sumber'] . "/" . $terbaikPhoton['akurasi'] . "/skor=" . $skorPhoton . "]"
              . " lat={$terbaikPhoton['lat']} lng={$terbaikPhoton['lng']} nama=" . mb_substr((string) $terbaikPhoton['display_name'], 0, 90));
        botCacheSimpan($kunciGeo, $terbaikPhoton, 604800);
        return $terbaikPhoton;
    }

    logIt("GEOCODE: tidak ditemukan setelah " . count($kandidat) . " kandidat - '$address'");
    botCacheSimpan($kunciGagal, 1, 900);
    return null;
}

/**
 * Menyusun variasi query dari alamat yang diketik pelanggan, dari yang paling
 * lengkap ke yang paling sederhana.
 */
function geocodeCandidates($address) {
    $t = mb_strtolower(trim((string)$address), 'UTF-8');
    // buang kalimat pengantar/obrolan pelanggan
    $t = preg_replace('/\b(?:ini\s+)?(?:lokasi|alamat|posisi|share|kirim|ini)\s*(?:saya\s*)?(?:di\s*)?(?:sini|disini)?\b/u', ' ', $t);
    $t = preg_replace('/^\s*\d+\s*[,.\-]\s*/u', ' ', $t);      // nomor urut di depan ("1, ")
    $t = preg_replace('/[^\p{L}\p{N}\s,.\-\/]/u', ' ', $t);
    $t = trim(preg_replace('/\s+/u', ' ', $t), " ,.;-");

    $keluar = [];
    $tambah = function ($q) use (&$keluar) {
        $q = trim(preg_replace('/\s+/u', ' ', (string)$q), " ,.;-");
        $q = trim(preg_replace('/\s*,\s*/u', ', ', $q));
        if (mb_strlen($q) >= 8 && !in_array($q, $keluar, true)) {
            $keluar[] = $q;
        }
    };

    $tambah($t);                                                    // 1. apa adanya (sudah dibersihkan)
    $tanpaNo = preg_replace('/\bno(?:mor)?\.?\s*\d+[a-z]?\b/u', ' ', $t);
    $tambah($tanpaNo);                                              // 2. tanpa nomor rumah
    $sederhana = preg_replace('/\b\d{5}\b/u', ' ', $tanpaNo);       //    tanpa kode pos
    $sederhana = preg_replace('/\b(?:kota|kabupaten|kab|provinsi|prov|kecamatan|kec|kelurahan|kel)\b\.?/u', ' ', $sederhana);
    $tambah($sederhana);                                            // 3. tanpa kode pos & kata administratif

    $bagian = array_values(array_filter(array_map('trim', explode(',', $sederhana))));
    if (count($bagian) > 3) $tambah(implode(', ', array_slice($bagian, -3)));  // 4. 3 komponen terakhir
    if (count($bagian) > 2) $tambah(implode(', ', array_slice($bagian, -2)));  // 5. 2 komponen terakhir

    // 6-8. Buang RT/RW lalu ambil 4/3 komponen terakhir. Sebab (bug 8 Des 2026,
    // nomor 6287828812179): "RT.3/RW.6" membuat kandidat tingkat kelurahan tidak
    // pernah terbentuk, sehingga alamat valid (Cengkareng, Jakarta Barat) gagal
    // di-geocode dan bot memakai koordinat ngawur dari halaman Google.
    $tanpaRt = preg_replace('/\brt\s*\.?\s*\d{1,3}\s*\/?\s*rw\s*\.?\s*\d{1,3}\b/u', ' ', $sederhana);
    $tanpaRt = trim(preg_replace('/\s+/u', ' ', $tanpaRt), " ,.;-/");
    if ($tanpaRt !== $sederhana) {
        $bagianRt = array_values(array_filter(array_map('trim', explode(',', $tanpaRt))));
        if (count($bagianRt) > 4) $tambah(implode(', ', array_slice($bagianRt, -4)));
        if (count($bagianRt) > 3) $tambah(implode(', ', array_slice($bagianRt, -3)));
        if (count($bagianRt) > 2) $tambah(implode(', ', array_slice($bagianRt, -2)));
    }

    return $keluar;
}

/**
 * Memilih kandidat hasil geocode yang paling cocok dengan alamat yang ditulis
 * pelanggan.
 *
 * Kenapa perlu: sebelumnya hanya hasil PERTAMA dari Nominatim yang dipakai.
 * Untuk alamat Indonesia yang lengkap, hasil pertama sering kali hanya tingkat
 * kota — contoh nyata 12 Okt 2026: pelanggan menulis "Jalan Buaran - Rawa Buntu
 * No.51, Cilenggang, Kec. Serpong, Kota Tangerang Selatan" tetapi yang terpakai
 * "Tangerang Selatan", sehingga jarak dihitung dari titik tengah kota (19,5 km)
 * dan bisa jauh meleset. Sekarang beberapa kandidat diambil, lalu dipilih yang
 * bagian wilayahnya benar-benar cocok (jalan/kelurahan/kecamatan), dan yang
 * lebih rinci diutamakan.
 */
function geocodeKataKunci($alamat) {
    $t = mb_strtolower((string) $alamat, 'UTF-8');
    $t = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $t);
    $buang = ['jalan', 'jl', 'jln', 'no', 'nomor', 'kota', 'kabupaten', 'kab',
              'provinsi', 'prov', 'kecamatan', 'kec', 'kelurahan', 'kel', 'desa',
              'indonesia', 'rt', 'rw', 'blok', 'dari', 'ini', 'saya', 'lokasi',
              'alamat', 'posisi', 'share', 'kirim', 'sini', 'disini'];
    $keluar = [];
    foreach (preg_split('/\s+/u', trim($t)) as $w) {
        if (mb_strlen($w) < 3 || in_array($w, $buang, true)) continue;
        if (!in_array($w, $keluar, true)) $keluar[] = $w;
    }
    return $keluar;
}

function geocodePilihTerbaik(array $daftar, $alamatAsli) {
    if (empty($daftar)) return null;
    $kata = geocodeKataKunci($alamatAsli);

    // Bobot per tingkat wilayah: yang lebih rinci lebih menentukan.
    $rinci = [
        'house_number'   => 8,
        'road'           => 8,
        'neighbourhood'  => 7,
        'suburb'         => 6,
        'village'        => 6,
        'city_district'  => 6,
        'postcode'       => 4,
        'county'         => 4,
        'city'           => 2,
        'town'           => 2,
        'municipality'   => 2,
        'state'          => 1,
    ];

    $terbaik = null;
    $skorTerbaik = -1;
    foreach ($daftar as $k) {
        $alamat = is_array($k['address'] ?? null) ? $k['address'] : [];
        $teks = mb_strtolower((string) ($k['display_name'] ?? '') . ' ' . implode(' ', array_map('strval', $alamat)), 'UTF-8');

        $skor = 0;
        foreach ($kata as $w) {
            if ($w !== '' && mb_strpos($teks, $w) !== false) $skor += 2;
        }
        foreach ($rinci as $kol => $bobot) {
            $nilai = mb_strtolower((string) ($alamat[$kol] ?? ''), 'UTF-8');
            if ($nilai === '') continue;
            foreach ($kata as $w) {
                if (mb_strpos($nilai, $w) !== false) { $skor += $bobot; break; }
            }
        }
        if ($skor > $skorTerbaik) { $skorTerbaik = $skor; $terbaik = $k; }
    }

    if (!$terbaik) return null;
    // Skor >= 8 berarti ada kecocokan tingkat jalan/kelurahan -> dianggap alamat,
    // bukan sekadar perkiraan wilayah.
    $terbaik['akurasi'] = ($skorTerbaik >= 8) ? 'alamat' : 'perkiraan';
    $terbaik['skor'] = $skorTerbaik;
    return $terbaik;
}

function geocodeNominatim($q, $alamatAsli = '') {
    $url = 'https://nominatim.openstreetmap.org/search?'
         . http_build_query([
             'q'              => $q,
             'format'         => 'json',
             'limit'          => 5,          // ambil beberapa, bukan hanya yang pertama
             'countrycodes'   => 'id',
             'addressdetails' => 1,
         ]);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 6,
        CURLOPT_HTTPHEADER     => ['User-Agent: IstanaKomputerBot/1.0 (istanakomputer.com)'],
    ]);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);

    if ($err || empty($raw)) {
        logIt("GEOCODE nominatim error: $err");
        return null;
    }

    $data = json_decode($raw, true);
    if (empty($data) || !is_array($data)) {
        return null;
    }

    $kandidat = [];
    foreach ($data as $d) {
        if (!isset($d['lat'], $d['lon'])) continue;
        $kandidat[] = [
            'lat'          => (float) $d['lat'],
            'lng'          => (float) $d['lon'],
            'display_name' => $d['display_name'] ?? $q,
            'sumber'       => 'nominatim',
            'query'        => $q,
            'address'      => $d['address'] ?? [],
            'importance'   => $d['importance'] ?? 0,
        ];
    }
    if (empty($kandidat)) return null;

    return geocodePilihTerbaik($kandidat, $alamatAsli !== '' ? $alamatAsli : $q);
}

function geocodePhoton($q, $alamatAsli = '') {
    $url = 'https://photon.komoot.io/api?' . http_build_query(['q' => $q, 'limit' => 5]);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 6,
        CURLOPT_HTTPHEADER     => ['User-Agent: IstanaKomputerBot/1.0 (istanakomputer.com)'],
    ]);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);

    if ($err || empty($raw)) {
        logIt("GEOCODE photon error: $err");
        return null;
    }

    $data = json_decode($raw, true);
    $fitur = $data['features'] ?? [];
    if (empty($fitur) || !is_array($fitur)) {
        return null;
    }

    $kandidat = [];
    foreach ($fitur as $f) {
        $c = $f['geometry']['coordinates'] ?? null;
        if (!$c) continue;
        $p = $f['properties'] ?? [];
        $nama = $p['name'] ?? ($p['street'] ?? $q);
        if (!empty($p['housenumber'])) $nama .= ' No. ' . $p['housenumber'];
        if (!empty($p['city'])) $nama .= ', ' . $p['city'];
        $kandidat[] = [
            'lat'          => (float) $c[1],
            'lng'          => (float) $c[0],
            'display_name' => $nama,
            'sumber'       => 'photon',
            'query'        => $q,
            // Photon memakai nama kolom berbeda; disamakan agar penilaian
            // kecocokan (geocodePilihTerbaik) berlaku sama seperti Nominatim.
            'address'      => [
                'road'          => $p['street'] ?? '',
                'house_number'  => $p['housenumber'] ?? '',
                'neighbourhood' => $p['locality'] ?? '',
                'suburb'        => $p['district'] ?? '',
                'village'       => $p['village'] ?? '',
                'city_district' => $p['district'] ?? '',
                'city'          => $p['city'] ?? '',
                'county'        => $p['county'] ?? '',
                'state'         => $p['state'] ?? '',
                'postcode'      => $p['postcode'] ?? '',
            ],
        ];
    }
    if (empty($kandidat)) return null;

    return geocodePilihTerbaik($kandidat, $alamatAsli !== '' ? $alamatAsli : $q);
}

// ══════════════════════════════════════════════════════════════════════════════
// BERSIHKAN TEKS SEBELUM GEOCODING (perbaikan 15 Okt 2026)
//
// Bukti lapangan: 15 Okt 13:44:47 nomor 628136548995 menempel SELURUH teks
// konfirmasi pesanan ke chat. Pengekstrak alamat memperlakukan seluruh badan
// pesan sebagai calon alamat -> geocoding jalan ~5 detik lalu gagal
// ("tidak ditemukan setelah 1 kandidat"), padahal alamat kirimnya sudah ada di
// data pesanan (ci_rentals.domisili = "Apartemen cibubur village Jl radar auri no 1").
//
// Aturan: baris template pesanan (No. Pesanan, Laptop, Durasi, Ongkir, Rp, dll.)
// TIDAK PERNAH memuat alamat, dan kalimat "konfirmasi pesanan" adalah konfirmasi
// — bukan alamat.
// ══════════════════════════════════════════════════════════════════════════════

/** Apakah satu baris pesan adalah baris template pesanan/invoice? */
function barisTemplatePesanan($baris) {
    $b = mb_strtolower(trim((string) $baris), 'UTF-8');
    if ($b === '') return true;

    $penanda = array(
        'pesanan sewa', 'invoice', 'no. pesanan', 'nomor pesanan', 'no pesanan', 'no order',
        'nomor order', 'order id', 'kode booking', 'nama penyewa', 'nama pribadi',
        'laptop', 'unit :', 'unit:', 'tipe unit', 'kode unit', 'mulai sewa', 'selesai sewa',
        'durasi', 'lama sewa', 'biaya admin', 'biaya antar', 'antar jemput', 'ongkir',
        'ongkos kirim', 'deposit', 'jaminan', 'total bayar', 'total sewa', 'subtotal',
        'status pembayaran', 'status pesanan', 'belum dibayar', 'sudah dibayar', 'lunas',
        'metode pembayaran', 'cara bayar', 'transfer bank', 'datang ke toko', 'cod',
        'tagihan', 'pembayaran', 'link form', 'link pendaftaran', 'data pendaftaran',
        'konfirmasi pesanan', 'mohon konfirmasi', 'tolong konfirmasi', 'silahkan konfirmasi',
        'silakan konfirmasi', 'sudah saya isi', 'sudah di isi', 'sudah saya isikan',
        'mohon di proses', 'mohon diproses', 'silahkan diproses', 'silakan diproses',
        'mohon segera', 'ditunggu', 'regards', 'hormat saya', 'syarat', 'ketentuan',
        'rp', 'status :', 'status:',
    );
    foreach ($penanda as $p) {
        if (mb_strpos($b, $p) !== false) return true;
    }
    return false;
}

/**
 * Bersihkan badan pesan pelanggan → kandidat alamat.
 * Membuang emoji, simbol/garis kotak, bullet, penanda markdown, dan baris template
 * pesanan. Baris yang MEMUAT label alamat (Alamat:/Domisili:) tetap dipakai — isi
 * setelah labelnya. Mengembalikan '' bila tidak ada yang tersisa (artinya pesan
 * itu memang bukan alamat → jangan di-geocode).
 */
function bersihkanTeksAlamat($teks) {
    $teks = (string) $teks;
    if (trim($teks) === '') return '';

    // Emoji/pictograph, panah, simbol teknis, bullet, spinner, variasi selector,
    // zero-width, dan garis kotak (─ ━ ═ ▌ █ …).
    $teks = preg_replace('/[\x{1F000}-\x{1FAFF}\x{2190}-\x{21FF}\x{2300}-\x{23FF}\x{2460}-\x{24FF}\x{25A0}-\x{27BF}\x{2B00}-\x{2BFF}\x{FE0F}\x{200B}-\x{200D}\x{2060}]/u', ' ', $teks);
    $teks = preg_replace('/[\x{2500}-\x{257F}\x{2580}-\x{259F}]/u', ' ', $teks);
    $teks = preg_replace('/[*_`~|]+/u', ' ', $teks);

    $keluar = array();
    foreach (preg_split('/\R+/u', $teks) as $baris) {
        $baris = trim(preg_replace('/\s+/u', ' ', (string) $baris));
        if ($baris === '') continue;

        // Label alamat eksplisit → ambil isinya saja.
        if (preg_match('/\b(alamat|domisili|dikirim ke|antar ke|kirim ke|lokasi)\b\s*[:\-]?\s*(.+)$/iu', $baris, $m)) {
            $isi = trim((string) $m[2]);
            $isi = preg_replace('/^\s*(?:saya|aku|kami|gue|sy)\s+/iu', '', $isi);
            if (mb_strlen($isi) >= 8) $keluar[] = $isi;
            continue;
        }

        if (barisTemplatePesanan($baris)) continue;
        $keluar[] = $baris;
    }

    return trim(implode(', ', $keluar), " ,.");
}

/**
 * Apakah pesan ini KONFIRMASI PESANAN (bukan alamat)?
 * Ditandai oleh nomor invoice (INV…) atau kalimat konfirmasi yang lazim dipakai
 * pelanggan saat menempel ulang pesanannya.
 */
function pesanKonfirmasiPesanan($teks) {
    $asli = (string) $teks;
    if ($asli === '') return false;
    if (preg_match('/\bINV[A-Z0-9]{6,}\b/i', $asli)) return true;

    $t = mb_strtolower($asli, 'UTF-8');
    foreach (array('konfirmasi pesanan', 'mohon konfirmasi', 'tolong konfirmasi',
                   'silahkan konfirmasi', 'silakan konfirmasi', 'mohon di proses',
                   'mohon diproses', 'silahkan diproses', 'silakan diproses',
                   'sudah saya isi', 'sudah di isi', 'sudah saya isikan',
                   'pesanan sewa laptop') as $p) {
        if (mb_strpos($t, $p) !== false) return true;
    }
    return false;
}

/**
 * Alamat PENGIRIMAN dari data pesanan (ci_rentals), bukan dari badan chat.
 * Dipakai untuk pesan konfirmasi pesanan / pesan berkode INV, dan sebagai
 * cadangan bila geocoding teks pelanggan gagal.
 *
 * Sumber: kolom domisili (isi form pendaftaran), atau susunan wilayah
 * current/KTP bila domisili kosong.
 *
 * @return array{teks:string, sumber:string}
 */
function alamatDariPesanan($pdo, $invoice = '', $phone = '') {
    $kosong = array('teks' => '', 'sumber' => '');
    if (!$pdo) return $kosong;

    $kolom = "invoice_number, domisili, lokasi, desa_current, kecamatan_current, kabupaten_current, provinsi_current,
              desa_ktp, kecamatan_ktp, kabupaten_ktp, provinsi_ktp";
    $row = null;
    try {
        if ($invoice !== '') {
            $st = $pdo->prepare("SELECT $kolom FROM ci_rentals WHERE invoice_number = ? LIMIT 1");
            $st->execute(array($invoice));
            $row = $st->fetch(PDO::FETCH_ASSOC);
        }
        if (!$row && $phone !== '') {
            $suf = substr(preg_replace('/\D/', '', (string) $phone), -9);
            if (strlen($suf) >= 8) {
                $st = $pdo->prepare("SELECT $kolom FROM ci_rentals
                                     WHERE REGEXP_REPLACE(whatsapp, '[^0-9]', '') LIKE ?
                                     ORDER BY created_at DESC LIMIT 1");
                $st->execute(array('%' . $suf));
                $row = $st->fetch(PDO::FETCH_ASSOC);
            }
        }
    } catch (\Throwable $e) {
        logIt("ALAMAT PESANAN: kueri gagal: " . $e->getMessage());
        return $kosong;
    }
    if (!$row) return $kosong;

    $bersih = function ($v) {
        $v = trim((string) $v);
        return (strtolower($v) === 'null' || $v === '') ? '' : $v;
    };

    $domisili = $bersih($row['domisili'] ?? '');
    if ($domisili === '') $domisili = $bersih($row['lokasi'] ?? '');
    if ($domisili === '') {
        $wilayah = array();
        foreach (array('desa_current', 'kecamatan_current', 'kabupaten_current', 'provinsi_current') as $c) {
            $v = $bersih($row[$c] ?? '');
            if ($v !== '') $wilayah[] = $v;
        }
        $domisili = implode(', ', $wilayah);
    }
    if ($domisili === '') {
        $wilayah = array();
        foreach (array('desa_ktp', 'kecamatan_ktp', 'kabupaten_ktp', 'provinsi_ktp') as $c) {
            $v = $bersih($row[$c] ?? '');
            if ($v !== '') $wilayah[] = $v;
        }
        $domisili = implode(', ', $wilayah);
    }

    return array(
        'teks'   => $domisili,
        'sumber' => 'ci_rentals' . ($bersih($row['invoice_number'] ?? '') !== '' ? ' ' . $bersih($row['invoice_number']) : ''),
    );
}

/**
 * Balasan sekali untuk pesan pelanggan yang tiba TANPA isi (bentuk yang muncul
 * saat share-location tidak terpetakan) supaya pelanggan tidak diabaikan diam-diam.
 * Dibatasi 1 balasan / 10 menit per nomor.
 */
function kirimPermintaanLokasiKosong($pdo, $phone) {
    try {
        $sebelum = expGetPending($pdo, $phone, 'pesan_kosong');
        if (is_array($sebelum) && !empty($sebelum['ts']) && (time() - (int) $sebelum['ts']) < 600) {
            logIt("PESAN KOSONG: sudah dibalas < 10 menit lalu, tidak diulang (phone=$phone)");
            return false;
        }
    } catch (\Throwable $e) {
        // gerbang pending gagal → tetap balas (lebih baik daripada diam)
    }

    $cfg     = botLoadConfig();
    $token   = $cfg['wablas_token'] ?? '';
    $url     = rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/');
    $replyMsg = "Mohon maaf kak, pesan/lokasinya belum bisa kami baca 🙏\n\n"
              . "Boleh dikirim ulang lewat *share location* (📍 lampiran → Lokasi) atau tuliskan alamat lengkapnya "
              . "(nama jalan, nomor, RT/RW, kelurahan, kecamatan) ya kak.";

    sendWA($phone, $replyMsg, $token, $url);
    if ($pdo) {
        saveHistory($pdo, $phone, 'assistant', $replyMsg);
        try {
            expSavePending($pdo, $phone, array('ts' => time()), 'pesan_kosong');
        } catch (\Throwable $e) {
            logIt("PESAN KOSONG: simpan penanda gagal: " . $e->getMessage());
        }
    }
    logIt("PESAN KOSONG: balasan minta share location/alamat dikirim ke $phone");
    return true;
}

/**
 * Label metode jarak untuk pelanggan: satu lokasi = satu angka, dan metodenya
 * disebutkan supaya tidak menyesatkan (rute berkendara vs estimasi garis lurus).
 */
function metodeJarakTeks() {
    $m = (string) ($GLOBALS['_jarak_metode'] ?? '');
    if ($m === 'rute') {
        return 'jarak tempuh rute berkendara (OSRM) dari toko';
    }
    if ($m === 'estimasi_garis_lurus') {
        return 'perkiraan jalan darat = jarak garis lurus x1,35 (rute OSRM sedang tidak bisa dihubungi)';
    }
    return 'metode jarak tidak tercatat';
}

function looksLikeFullAddress($text) {
    $text = trim((string) $text);
    if (mb_strlen($text) < 15) return false;
    if (!preg_match('/\d/', $text)) return false;
    if (!preg_match('/\p{L}/u', $text)) return false;

    // Kata kunci HARUS cocok sebagai KATA UTUH. Dulu dicari sebagai substring
    // sehingga "indoma'rt 'lantai 1" lolos sebagai alamat (kata kunci 'rt ') dan
    // obrolan biasa pun di-geocode — bukti 15 Okt 13:50:05 nomor 628136548995:
    // "Atau atau ketemuan di indomart lantai 1" menghasilkan lokasi "Atap seng,
    // dinding gedeg, lantai semen No. 124, Tema Tana" (NTT) & jarak 1965,3 km.
    $keywords = ['jl.', 'jl', 'jalan', 'gg.', 'gg', 'gang', 'no.', 'no', 'rt.', 'rt', 'rw.', 'rw',
                 'kec.', 'kec', 'kecamatan', 'kel.', 'kel', 'kelurahan', 'kabupaten', 'kota',
                 'komplek', 'kompleks', 'perum', 'blok', 'apartemen', 'apartment', 'tower',
                 'rusun', 'perumahan', 'dusun', 'desa'];
    $lower = mb_strtolower($text, 'UTF-8');
    foreach ($keywords as $kw) {
        $pola = '/(?<![\p{L}\p{N}])' . preg_quote($kw, '/') . '(?![\p{L}\p{N}])/u';
        if (preg_match($pola, $lower)) return true;
    }
    return false;
}

function getOngkirRanges($pdo) {
    if (!$pdo) return [];
    try {
        $stmt = $pdo->query("SELECT constants_id, category_name, field_one, field_two, min_km, max_km, jenis_penyewa FROM ci_erp_constants WHERE type='biaya_kirim' ORDER BY min_km ASC, constants_id ASC");
        return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
    } catch (Exception $e) {
        logIt("WARN getOngkirRanges error: " . $e->getMessage());
        return [];
    }
}

// ══════════════════════════════════════════════════════════════════════════════
// AMBANG JARAK & TARIF — dibaca dari BASIS DATA menu Biaya Kirim
// (ci_erp_constants type='biaya_kirim'), BUKAN angka keras di kode.
//
// Keputusan pemilik 14 Okt 2026:
//   • Baris tarif bernilai 0 TIDAK PERNAH dikutip ke pelanggan ("Rp0" dilarang);
//     bila seluruh tier satu jenis sewa bernilai 0, jangan menyebut angka sama
//     sekali — arahkan ke admin.
//   • Pribadi: batas layanan = tier pribadi terakhir di DB (kini 35 km).
//   • Perusahaan: sampai 50 km. Rentang yang tarifnya belum ada di DB → bot
//     menyampaikan tarifnya akan dikonfirmasi admin, TANPA mengarang angka.
//   • Jarak di luar jangkauan → kalimat "belum bisa kami layani" di semua jalur
//     (bukan janji "dikoordinasikan dengan tim admin").
//
// Cadangan aman: DB tak terjangkau / kueri gagal → ambang lama 20/28/35
// (+ perusahaan 50 km); bot tetap menjawab — tidak error, tidak diam.
// ══════════════════════════════════════════════════════════════════════════════

/** Format angka km tanpa desimal nol (50.0 → "50", 17.7 → "17.7"). */
function angkaKm($km) {
    $km = (float) $km;
    if (abs($km - round($km)) < 0.05) return (string) (int) round($km);
    return rtrim(rtrim(number_format($km, 1, '.', ''), '0'), '.');
}

/** Label rentang dari baris tarif DB, mis. ['min'=>21,'max'=>28] → "21–28 km". */
function rentangOngkirTeks($rentang) {
    if (!is_array($rentang) || !isset($rentang['max'])) return '';
    return angkaKm($rentang['min'] ?? 0) . '–' . angkaKm($rentang['max']) . ' km';
}

/**
 * Ambang km → tier harga, dibaca dari basis data menu Biaya Kirim.
 *
 * @param  ?PDO $pdo
 * @return array{batas: array, rentang: array, maks_pribadi: float, maks_perusahaan: float, dari_db: bool}
 */
function ambangJarakOngkir($pdo) {
    static $cache = null;
    if (is_array($cache)) return $cache;

    // Cadangan aman = ambang yang berlaku sekarang (dipakai bila DB gagal/kosong).
    $hasil = [
        'batas'           => [20.0, 28.0, 35.0],
        'rentang'         => [
            ['min' => 0.0,  'max' => 20.0],
            ['min' => 21.0, 'max' => 28.0],
            ['min' => 29.0, 'max' => 35.0],
        ],
        'maks_pribadi'    => 35.0,
        'maks_perusahaan' => 50.0,
        'dari_db'         => false,
    ];

    try {
        $ranges = getOngkirRanges($pdo);
        if (empty($ranges)) {
            logIt("WARN ambangJarakOngkir: DB kosong/tak terbaca — pakai ambang cadangan 20/28/35 + perusahaan 50 km");
            $cache = $hasil;
            return $cache;
        }

        // Tier pribadi; bila belum ada label pribadi, pakai tier 'semua' (perilaku lama).
        $pribadi = [];
        foreach ($ranges as $r) {
            $rj = strtolower(trim($r['jenis_penyewa'] ?? 'semua'));
            if (($rj === 'pribadi' || $rj === '') && (float)($r['max_km'] ?? 0) > 0) $pribadi[] = $r;
        }
        if (empty($pribadi)) {
            foreach ($ranges as $r) {
                $rj = strtolower(trim($r['jenis_penyewa'] ?? 'semua'));
                if ($rj === 'semua' && (float)($r['max_km'] ?? 0) > 0) $pribadi[] = $r;
            }
        }
        if (!empty($pribadi)) {
            usort($pribadi, fn($a, $b) => (float)($a['min_km'] ?? 0) <=> (float)($b['min_km'] ?? 0));
            $batas = []; $rentang = [];
            foreach ($pribadi as $r) {
                $batas[]   = (float) $r['max_km'];
                $rentang[] = ['min' => (float)($r['min_km'] ?? 0), 'max' => (float) $r['max_km']];
            }
            $hasil['batas']        = $batas;
            $hasil['rentang']      = $rentang;
            $hasil['maks_pribadi'] = end($batas);
            $hasil['dari_db']      = true;
        }

        // Perusahaan: batas layanan tidak pernah turun di bawah keputusan pemilik (50 km)
        // hanya karena tiernya belum diisi di DB; kalau DB punya tier lebih jauh, ikut DB.
        $maksPerusahaan = 0.0;
        foreach ($ranges as $r) {
            $rj = strtolower(trim($r['jenis_penyewa'] ?? 'semua'));
            if ($rj === 'perusahaan') $maksPerusahaan = max($maksPerusahaan, (float)($r['max_km'] ?? 0));
        }
        $hasil['maks_perusahaan'] = max(50.0, $maksPerusahaan);

        logIt(sprintf('AMBANG ONGKIR dari DB: pribadi %s km (batas %s), perusahaan s.d. %s km',
            angkaKm($hasil['maks_pribadi']), implode('/', array_map(fn($b) => angkaKm($b), $hasil['batas'])), angkaKm($hasil['maks_perusahaan'])));
    } catch (\Throwable $e) {
        logIt("WARN ambangJarakOngkir: " . $e->getMessage() . " — pakai ambang cadangan 20/28/35 + perusahaan 50 km");
    }

    $cache = $hasil;
    return $cache;
}

/**
 * Angka tarif yang BOLEH dikutip ke pelanggan.
 * Keputusan pemilik: baris bernilai 0 tidak pernah dikutip (jangan sampai
 * muncul "Rp0") — kolom 0 dilewati, dua-duanya 0 berarti null.
 *
 * @return ?array{antar:int, jemput:int}
 */
function ongkirInfoTampil($ongkirInfo) {
    if (empty($ongkirInfo) || !empty($ongkirInfo['out_of_range'])) return null;
    $antar  = (int) ($ongkirInfo['antar_saja'] ?? 0);
    $jemput = (int) ($ongkirInfo['antar_jemput'] ?? 0);
    if ($antar <= 0 && $jemput <= 0) return null;
    return ['antar' => $antar, 'jemput' => $jemput];
}

/** Baris ongkir ringkas (jalur "jenis sewa belum diketahui"); '' bila tanpa angka. */
function ongkirTeksRingkas($ongkirInfo, $jarakTeks) {
    $t = ongkirInfoTampil($ongkirInfo);
    if (!$t) return '';
    $bagian = [];
    if ($t['antar']  > 0) $bagian[] = 'antar saja Rp' . number_format($t['antar'], 0, ',', '.');
    if ($t['jemput'] > 0) $bagian[] = 'antar-jemput Rp' . number_format($t['jemput'], 0, ',', '.');
    // Ditulis kalimat biasa (tanpa bintang/bullet/emoji) supaya tidak terasa template
    // otomatis — Owner 11 Des 2026. Isi angka tidak berubah.
    return "\nOngkir ke lokasi kakak ({$jarakTeks}): " . implode(', ', $bagian) . ", terpisah dari biaya sewa ya kak.\n";
}

/** Baris ongkir bentuk daftar (jalur Pribadi/Perusahaan); '' bila tanpa angka. */
function ongkirTeksDaftar($ongkirInfo, $jarakTeks) {
    $t = ongkirInfoTampil($ongkirInfo);
    if (!$t) return '';
    $bagian = [];
    if ($t['antar']  > 0) $bagian[] = 'diantar Rp' . number_format($t['antar'], 0, ',', '.');
    if ($t['jemput'] > 0) $bagian[] = 'antar & jemput Rp' . number_format($t['jemput'], 0, ',', '.');
    // Kalimat biasa, tanpa bintang/bullet/emoji (Owner 11 Des 2026). Angka tetap sama.
    return "\nUntuk jarak {$jarakTeks} ongkirnya: ambil sendiri di toko gratis, " . implode(', ', $bagian) . ". Ongkir terpisah dari biaya sewa ya kak.\n";
}

/**
 * true bila SEMUA tier milik jenis penyewa ini bernilai 0 (atau tidak ada tarif
 * yang bisa dibaca). Dipakai untuk mengarahkan pelanggan ke admin TANPA mengutip
 * angka sama sekali.
 */
function tarifJenisSewaKosong($pdo, $jenisPenyewa) {
    try {
        $ranges = getOngkirRanges($pdo);
        if (empty($ranges)) return true;

        $jenis = strtolower(trim((string) $jenisPenyewa));
        $pilih = [];
        foreach ($ranges as $r) {
            if (strtolower(trim($r['jenis_penyewa'] ?? 'semua')) === $jenis) $pilih[] = $r;
        }
        if (empty($pilih)) {   // jenis ini belum punya tier sendiri → pakai tier 'semua'
            foreach ($ranges as $r) {
                $rj = strtolower(trim($r['jenis_penyewa'] ?? 'semua'));
                if ($rj === 'semua' || $rj === '') $pilih[] = $r;
            }
        }
        if (empty($pilih)) return true;

        foreach ($pilih as $r) {
            if ((int)($r['field_one'] ?? 0) > 0 || (int)($r['field_two'] ?? 0) > 0) return false;
        }
        return true;
    } catch (\Throwable $e) {
        logIt("WARN tarifJenisSewaKosong: " . $e->getMessage());
        return true;
    }
}

/** Kalimat ketentuan minimal masa sewa untuk satu jarak; ambang & rentangnya dari DB. */
function ketentuanSewaJarak($pdo, $jarak) {
    $jarak = (float) $jarak;
    // Minimal masa sewa mengikuti tier: pakai jarak hasil pembulatan KE BAWAH supaya
    // 20,6 km tidak lagi dianggap "masuk tier 21-28 km" (aturan Owner 15 Okt 2026).
    $jarakTier = jarakTierOngkir($jarak);
    $a     = ambangJarakOngkir($pdo);
    foreach ($a['batas'] as $i => $batas) {
        if ($jarakTier > $batas) continue;
        if ($i === 0) {
            return "Pengantaran tersedia *tanpa minimal masa sewa* 😊";
        }
        $teks = rentangOngkirTeks($a['rentang'][$i] ?? []);
        if ($i === 1) {
            return "Untuk lokasi jarak {$teks}, berlaku *minimal masa sewa 2 minggu* ya kak 😊\n_(kalau durasinya lebih pendek, laptopnya bisa diambil langsung di toko kami — Gratis ongkir)_";
        }
        return "Untuk lokasi jarak {$teks}, berlaku *minimal masa sewa 1 bulan* ya kak 😊\n_(kalau durasinya lebih pendek, laptopnya bisa diambil langsung di toko kami — Gratis ongkir)_";
    }
    return '';
}

/**
 * Jarak 0 / negatif TIDAK SAH (berarti koordinat tidak pernah terbaca, bukan
 * lokasi di toko). Dulu jalur ini menampilkan "0 km" ke pelanggan.
 */
function jarakSah($jarak) {
    return is_numeric($jarak) && (float) $jarak > 0.05;
}

function pesanLokasiTidakTerbaca() {
    return "Mohon maaf kak, titik lokasinya belum bisa kami baca 🙏\n\n"
         . "Boleh dikirim ulang lewat *share location* (📍 lampiran → Lokasi) atau dituliskan alamat lengkapnya "
         . "(nama jalan, nomor, RT/RW, kelurahan, kecamatan) ya kak.";
}

/** Catatan metode jarak ke PELANGGAN (hanya bila angkanya estimasi, bukan rute). */
function catatanMetodeJarakPelanggan() {
    $m = (string) ($GLOBALS['_jarak_metode'] ?? '');
    if ($m === 'estimasi_garis_lurus') {
        return "\n\n_Catatan: angka jarak di atas masih *perkiraan* (jarak garis lurus × 1,35) karena layanan peta rute sedang tidak bisa dihubungi — bisa meleset beberapa km ya kak._";
    }
    return '';
}

function responJarakJenisBelumDiketahui($pdo, $jarak) {
    // Pertahanan terakhir: jarak tak sah tidak boleh dipakai menghitung ongkir.
    if (!jarakSah($jarak)) {
        logIt("JARAK JENIS BELUM DIKETAHUI: jarak='" . $jarak . "' tidak sah -> minta share location/alamat");
        return array('tanya_jenis' => false, 'reply' => pesanLokasiTidakTerbaca());
    }
    $hasil = responJarakJenisBelumDiketahuiInti($pdo, $jarak);
    if (!empty($hasil['reply'])) {
        $hasil['reply'] .= catatanMetodeJarakPelanggan();
    }
    return $hasil;
}

/**
 * Balasan saat JARAK sudah diketahui tetapi JENIS sewa (Pribadi/Perusahaan)
 * belum dijawab pelanggan. Dipakai jalur share-location DAN jalur konfirmasi
 * alamat supaya kalimatnya sama di semua jalur.
 *
 * @return array{tanya_jenis: bool, reply: string}
 */
function responJarakJenisBelumDiketahuiInti($pdo, $jarak) {
    $jarak      = (float) $jarak;
    // Teks ke pelanggan: bilangan bulat hasil pembulatan KE BAWAH (20,6 km -> "20 km"),
    // angka yang sama dengan pemilihan tier/batas jangkauan; presisi 1 desimal tetap di log.
    $jarakTeks  = jarakTampilTeks($jarak);
    // Batas jangkauan memakai jarak hasil pembulatan KE BAWAH (aturan Owner 15 Okt 2026):
    // 20,6 km = masih dalam jangkauan pribadi (tier 1-20 km).
    $jarakTier  = jarakTierOngkir($jarak);
    $a          = ambangJarakOngkir($pdo);
    logIt("JARAK JENIS BELUM DIKETAHUI: jarak presisi=" . number_format($jarak, 1, '.', '') . " km | tampil='{$jarakTeks}' | tier=" . $jarakTier);
    $kepala     = "Oke kak, lokasi kakak sudah kami terima 📍 (jarak sekitar *{$jarakTeks}* dari toko kami di Gang Kumpi, Makasar, Jakarta Timur).";
    $pertanyaan = "\n\nSebelum kami konfirmasi pengiriman, boleh tahu rencananya sewa untuk:\n1. 🏠 *Pribadi*\n2. 🏢 *Perusahaan / Kantor*";

    // Di luar jangkauan SEMUA jenis → terus terang, jangan janjikan koordinasi admin.
    if ($jarakTier > $a['maks_perusahaan']) {
        return [
            'tanya_jenis' => false,
            'reply' => $kepala . "\n\nUntuk jarak di atas " . angkaKm($a['maks_perusahaan']) . " km, pengantaran *belum bisa kami layani* karena di luar jangkauan operasional pengantaran kami ya kak 🙏\n\nNamun kakak tetap bisa menyewa dengan memilih opsi *ambil langsung ke toko kami* di Gang Kumpi, Makasar, Jakarta Timur (Gratis biaya pengantaran/Rp0).",
        ];
    }

    // Di atas batas Pribadi tetapi masih dalam batas Perusahaan.
    if ($jarakTier > $a['maks_pribadi']) {
        return [
            'tanya_jenis' => true,
            'reply' => $kepala . "\n\nUntuk jarak di atas " . angkaKm($a['maks_pribadi']) . " km, pengantaran sewa *Pribadi* *belum bisa kami layani* ya kak 🙏 — khusus sewa *Perusahaan / Kantor*, pengantaran masih kami layani sampai " . angkaKm($a['maks_perusahaan']) . " km." . $pertanyaan,
        ];
    }

    // Dalam jangkauan pribadi: ongkir (kalau ada angkanya) + ketentuan minimal masa sewa.
    $ongkirHint = ongkirTeksRingkas(getOngkirByJarak($pdo, $jarak), $jarakTeks);
    if ($ongkirHint === '' && tarifJenisSewaKosong($pdo, 'pribadi') && tarifJenisSewaKosong($pdo, 'perusahaan')) {
        $ongkirHint = "\n💰 Untuk tarif pengantarannya akan kami konfirmasi oleh admin kami ya kak 🙏\n";
    }

    return [
        'tanya_jenis' => true,
        'reply' => $kepala . "\n" . ketentuanSewaJarak($pdo, $jarak) . $ongkirHint . $pertanyaan,
    ];
}

/**
 * Satu baris tarif untuk blok pengetahuan AI; '' bila tarifnya 0/0.
 * Baris bernilai 0 tidak boleh dikutip maupun dititipkan ke AI — kalau
 * diteruskan, AI akan mengutipnya sebagai "Rp0" ke pelanggan.
 */
function ongkirBarisPengetahuan($baris) {
    $antar  = (int) ($baris['field_one'] ?? 0);
    $jemput = (int) ($baris['field_two'] ?? 0);
    if ($antar <= 0 && $jemput <= 0) return '';

    $minK = angkaKm($baris['min_km'] ?? 0);
    $maxK = angkaKm($baris['max_km'] ?? 0);
    $lbl  = !empty($baris['category_name']) ? $baris['category_name'] : "{$minK} - {$maxK} km";

    $bagian = [];
    if ($antar  > 0) $bagian[] = 'Antar saja Rp' . number_format($antar, 0, ',', '.');
    if ($jemput > 0) $bagian[] = 'Antar & Jemput Rp' . number_format($jemput, 0, ',', '.');

    return "- Jarak {$minK}–{$maxK} km ({$lbl}): " . implode(', ', $bagian) . "\n";
}

function getOngkirByJarak($pdo, $jarakKm, $jenisPenyewa = 'pribadi') {
    $ranges = getOngkirRanges($pdo);
    if (empty($ranges)) return null;

    $jarak = (float)$jarakKm;
    $targetJenis = strtolower(trim($jenisPenyewa ?? 'pribadi'));

    // Filter tier berdasarkan jenis penyewa jika ada
    $filteredRanges = [];
    foreach ($ranges as $r) {
        $rj = strtolower(trim($r['jenis_penyewa'] ?? 'semua'));
        if ($rj === $targetJenis || $rj === 'semua' || empty($rj)) {
            $filteredRanges[] = $r;
        }
    }
    if (empty($filteredRanges)) {
        $filteredRanges = $ranges;
    }

    // Jika jarak (hasil pembulatan KE BAWAH, lihat OngkirTier) berada di bawah atau sama
    // dengan max_km tier pertama (misal 0 km s/d 1 km), masukkan ke tier pertama.
    // Satu sumber kebenaran bersama form publik: App\Libraries\OngkirTier::cocok().
    $hasilTier = \App\Libraries\OngkirTier::cocok($filteredRanges, $jarak);

    if (!empty($hasilTier['out_of_range'])) {
        $last = $hasilTier['tier'];
        return [
            'min_km'       => (float)($last['min_km'] ?? 0),
            'max_km'       => (float)($last['max_km'] ?? 0),
            'name'         => 'Di luar rentang tarif yang terdaftar',
            'antar_saja'   => 0,
            'antar_jemput' => 0,
            'out_of_range' => true
        ];
    }

    $r = $hasilTier['tier'];
    return [
        'min_km'       => (float)($r['min_km'] ?? 0),
        'max_km'       => (float)($r['max_km'] ?? 0),
        'name'         => $r['category_name'],
        'antar_saja'   => (int)($r['field_one'] ?? 0),
        'antar_jemput' => (int)($r['field_two'] ?? 0),
        'out_of_range' => false
    ];
}

/**
 * Balasan saat jarak + jenis penyewa sudah pasti. Pembungkus ini menjaga dua hal:
 *   1) jarak tidak sah (0 / kosong) TIDAK pernah ditampilkan sebagai "0 km";
 *   2) bila angkanya dari cadangan garis lurus (bukan rute OSRM), pelanggan diberi tahu.
 */
function responJarakJenisSewa($pdo, $phone, $jarak, $jenisPenyewa) {
    if (!jarakSah($jarak)) {
        logIt("JARAK JENIS SEWA: jarak='" . $jarak . "' tidak sah (koordinat tak terbaca) -> minta share location/alamat");
        return pesanLokasiTidakTerbaca();
    }
    // Link form WAJIB ikut begitu jarak/ongkir sudah keluar (Owner 11 Des 2026):
    // posisi ini paling tepat — lokasi sudah pasti & masih dalam jangkauan.
    $balasan = responJarakJenisSewaInti($pdo, $phone, $jarak, $jenisPenyewa) . catatanMetodeJarakPelanggan();
    return tempelLinkFormOtomatis($balasan, (string) $phone, $pdo, true);
}

/**
 * Susun balasan jarak + ongkir untuk jenis penyewa yang SUDAH PASTI.
 *
 * Isi cabangnya sama persis dengan gerbang "Pribadi / Perusahaan" yang lama —
 * dipindahkan ke fungsi supaya jalur share-location / konfirmasi alamat bisa
 * memakainya juga, tanpa menanyakan ulang hal yang sudah dijawab pelanggan.
 *
 * Sebab (14 Okt 2026, phone 628118981778): jawaban "pribadi" sudah tersimpan
 * di bot_wa_pending key `sewa_type` sejak 13 Okt 07:20, tetapi begitu pelanggan
 * share lokasi bot tetap bertanya "rencananya sewa untuk: 1. Pribadi
 * 2. Perusahaan/Kantor" — karena jalur lokasi tidak pernah membaca sewa_type.
 *
 * @param string $jenisPenyewa 'pribadi' | 'perusahaan'
 * @return string balasan siap kirim
 */
function responJarakJenisSewaInti($pdo, $phone, $jarak, $jenisPenyewa) {
    $jarak        = (float) $jarak;
    $jarakTeks    = jarakTampilTeks($jarak);   // ke pelanggan: bulat ke bawah, presisi tetap di log
    $jenisPenyewa = strtolower(trim((string) $jenisPenyewa));
    // Tier & batas jangkauan dipilih dari jarak hasil pembulatan KE BAWAH (aturan Owner
    // 15 Okt 2026): 20,9 km = tier 1-20 km, 35,9 km masih tier 29-35 km. Angka yang
    // ditampilkan ($jarakTeks) memakai pembulatan ke bawah yang sama supaya teks ke
    // pelanggan tidak berbeda dari tier yang dipakai. Presisi 1 desimal tetap di logIt
    // tiap cabang di bawah.
    $jarakTier    = jarakTierOngkir($jarak);
    // Ambang & batas jangkauan: dari menu Biaya Kirim (DB), dengan cadangan 20/28/35 + 50 km.
    $a            = ambangJarakOngkir($pdo);

    if ($jenisPenyewa === 'perusahaan') {
        $ongkirInfo = getOngkirByJarak($pdo, $jarak, 'perusahaan');
        // Tarif 0 tidak pernah dikutip (dulu di sini muncul "Rp0" untuk perusahaan 1–20 km).
        $ongkirMsg  = ongkirTeksDaftar($ongkirInfo, $jarakTeks);

        // Sewa perusahaan ditangani admin — pause bot supaya tidak mengganggu.
        // Dibungkus try/catch: kalau basis data sedang tak bisa diakses, bot tetap
        // membalas (pelanggan jangan dibiarkan diam hanya karena INSERT gagal).
        $nowStr = date('Y-m-d H:i:s');
        try {
            $pdo->prepare("INSERT INTO bot_paused_phones (phone, paused_by, status, created_at, updated_at) VALUES (?, 'customer', 'paused', ?, ?) ON DUPLICATE KEY UPDATE status='paused', created_at=VALUES(created_at), updated_at=VALUES(updated_at)")
                ->execute([$phone, $nowStr, $nowStr]);
        } catch (\Throwable $__e) {
            logIt("WARN pause nomor perusahaan gagal (DB?): " . $__e->getMessage());
        }
        logIt("JARAK JENIS SEWA perusahaan: jarak=$jarak km — paused for admin");

        // Keputusan pemilik 14 Okt 2026: perusahaan dilayani sampai 50 km (batas dari DB).
        // Perbandingan memakai jarak bulat ke bawah (aturan Owner 15 Okt 2026).
        if ($jarakTier > $a['maks_perusahaan']) {
            return "Oke kak! Lokasi kantor/perusahaan berjarak {$jarakTeks} dari toko kami di Gang Kumpi, Makasar. Untuk jarak di atas " . angkaKm($a['maks_perusahaan']) . " km, pengantaran belum bisa kami layani karena di luar jangkauan operasional pengantaran kami ya kak.";
        }

        // Tidak ada angka yang boleh dikutip (tarif masih 0 / rentang belum ada di menu
        // Biaya Kirim): JANGAN mengarang harga — sampaikan tarifnya dikonfirmasi admin.
        $catatanTarif = ($ongkirMsg === '')
            ? "\nUntuk tarif pengantarannya akan kami konfirmasi oleh admin kami ya kak 🙏"
            : '';

        return "Oke kak! Lokasi kantor/perusahaan berjarak {$jarakTeks} dari toko kami di Gang Kumpi, Makasar.{$ongkirMsg}{$catatanTarif}\nUntuk layanan dan pengantaran sewa perusahaan, mohon tunggu sebentar ya kak, kami sambungkan langsung ke admin kami.";
    }

    // Pribadi (juga dipakai sebagai default).
    $ongkirInfo = getOngkirByJarak($pdo, $jarak, 'pribadi');
    $ongkirMsg  = ongkirTeksDaftar($ongkirInfo, $jarakTeks);
    if ($ongkirMsg === '' && tarifJenisSewaKosong($pdo, 'pribadi')) {
        // Seluruh tier pribadi bernilai 0 → jangan kutip angka, arahkan ke admin.
        $ongkirMsg = "\nUntuk tarif pengantarannya akan kami konfirmasi oleh admin kami ya kak 🙏\n";
    }
    logIt("JARAK JENIS SEWA pribadi: jarak=$jarak km");

    // Ambang tier dibaca dari menu Biaya Kirim (lihat ambangJarakOngkir) —
    // dulu ditulis keras sebagai 20/28/35 di sini.
    foreach ($a['batas'] as $i => $batas) {
        if ($jarakTier > $batas) continue;
        if ($i === 0) {
            return "Siap kak! Lokasi kakak berjarak {$jarakTeks} dari Gang Kumpi, Makasar, masuk jangkauan pengantaran tanpa minimal masa sewa.{$ongkirMsg}\nKami antarkan langsung ke lokasi kakak ya. Rencananya mau sewa tipe apa dan berapa lama kak?";
        }
        $teks = rentangOngkirTeks($a['rentang'][$i] ?? []);
        if ($i === 1) {
            return "Siap kak! Lokasi kakak berjarak {$jarakTeks} dari Gang Kumpi, Makasar. Untuk jarak {$teks}, pengantaran berlaku dengan minimal masa sewa 2 minggu ya kak.{$ongkirMsg}\nKalau sewanya lebih pendek dari 2 minggu, tetap bisa ambil langsung di toko kami di Gang Kumpi, Makasar, Jakarta Timur (gratis ongkir).\nMau sewa 2 minggu atau lebih, atau ambil di toko kak?";
        }
        return "Siap kak! Lokasi kakak berjarak {$jarakTeks} dari Gang Kumpi, Makasar. Untuk jarak {$teks}, pengantaran berlaku dengan minimal masa sewa 1 bulan ya kak.{$ongkirMsg}\nKalau sewanya lebih pendek dari 1 bulan, tetap bisa ambil langsung di toko kami di Gang Kumpi, Makasar, Jakarta Timur (gratis ongkir).\nMau sewa 1 bulan atau lebih, atau ambil di toko kak?";
    }

    // Di luar batas layanan pengantaran kurir: bisa ambil mandiri ke toko.
    return "Maaf ya kak, untuk pengantaran ke lokasi dengan jarak {$jarakTeks} (di atas " . angkaKm($a['maks_pribadi']) . " km dari toko kami di Gang Kumpi, Makasar), saat ini di luar jangkauan kurir antar-jemput kami.\n\nTapi kakak tetap bisa menyewa dengan ambil langsung di toko kami di Gang Kumpi, Makasar, Jakarta Timur (gratis biaya pengantaran).";
}


/**
 * Jarak untuk MEMILIH tier ongkir / batas jangkauan — dibulatkan KE BAWAH ke
 * bilangan bulat km. Aturan Owner 15 Okt 2026: "20,9 masih ke hitung 20 km",
 * jadi 20,6 km = tier 1-20 km (bukan di luar jangkauan), 21,0-21,9 km = tier
 * 21-28, 35,9 km masih tier 29-35, dan mulai 36 km barulah di luar jangkauan.
 * Angka yang DITAMPILKAN ke pelanggan tetap 1 desimal; yang dibulatkan hanya
 * pencocokan tier supaya aturannya sama dengan form publik
 * (RentalPublic::calculateShipping). Nominal tarif tidak diubah.
 */
function jarakTierOngkir($jarak) {
    // Satu sumber kebenaran bersama form publik: App\Libraries\OngkirTier.
    return \App\Libraries\OngkirTier::jarakTier($jarak);
}

/**
 * Teks jarak yang DITAMPILKAN KE PELANGGAN lewat bot: bilangan bulat hasil pembulatan
 * KE BAWAH — sama dengan angka yang dipakai memilih tier & batas jangkauan
 * (aturan Owner 15 Okt 2026: "di tampilkan ke pelanggan dibulatkan saja 20 km").
 * 20,6 km -> '20 km', 28,9 km -> '28 km', 35,9 km -> '35 km'.
 *
 * Presisi 1 desimal TIDAK dibuang: angka `$jarak` tetap 1 desimal dan tetap ditulis
 * ke log/jejak internal (logIt di tiap jalur) untuk penelusuran.
 */
function jarakTampilTeks($jarak) {
    // Satu sumber kebenaran bersama form publik: App\Libraries\OngkirTier::teksTampil().
    return \App\Libraries\OngkirTier::teksTampil($jarak);
}

// ══════════════════════════════════════════════════════════════════════════════
// EXPENSE BOT FUNCTIONS
// ══════════════════════════════════════════════════════════════════════════════

function isExpensePhone($phone, $expensePhones) {
    $suffix = substr(preg_replace('/\D/', '', $phone), -9);
    return isset($expensePhones[$suffix]) ? $expensePhones[$suffix] : false;
}

function expParseNominal($str) {
    $str = strtolower(trim(str_replace(['.', ',', ' '], ['', '', ''], $str)));
    if (preg_match('/^(\d+(?:\.\d+)?)(jt|juta)$/i', $str, $m)) return (float)$m[1] * 1000000;
    if (preg_match('/^(\d+(?:\.\d+)?)(rb|ribu|k)$/i', $str, $m))  return (float)$m[1] * 1000;
    if (preg_match('/^\d+$/', $str)) return (float)$str;
    return null;
}

function expParseItems($text) {
    $lines = preg_split('/[\n;]+/', trim($text));
    $items = [];
    foreach ($lines as $line) {
        $line = trim($line);
        if (empty($line)) continue;
        if (!preg_match('/^(.+?)\s+([\d.,]+\s*(?:rb|ribu|k|jt|juta)?)\s*$/iu', $line, $m)) continue;
        $desc   = trim($m[1]);
        $amount = expParseNominal(trim($m[2]));
        if (!$amount || $amount < 100) continue;
        $items[] = ['desc' => $desc, 'amount' => $amount];
    }
    return count($items) > 0 ? $items : null;
}

function expGetPersonalCategory($desc, $endpoint, $apiKey, $model) {
    $categories = ['Kebutuhan Pokok','Transportasi','Kesehatan','Hiburan','Pendidikan','Cicilan/Utang','Belanja','Makan & Minum','Lainnya'];
    $catList = implode(', ', $categories);
    $prompt  = "Tentukan kategori pengeluaran untuk: \"$desc\"\n"
             . "Pilih SATU dari: $catList\n"
             . "Jika tidak ada yang cocok sama sekali, jawab: BUAT_BARU:<nama kategori baru>\n"
             . "Jawab HANYA nama kategori atau BUAT_BARU:<nama>.";
    $body = json_encode(['model'=>$model,'messages'=>[['role'=>'user','content'=>$prompt]],'max_tokens'=>30,'temperature'=>0.1]);
    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,
        CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer '.$apiKey],
        CURLOPT_POSTFIELDS=>$body,CURLOPT_TIMEOUT=>15]);
    $raw  = curl_exec($ch); curl_close($ch);
    $data = json_decode($raw, true);
    $cat  = trim($data['choices'][0]['message']['content'] ?? 'Lainnya');

    // Cek apakah AI minta buat kategori baru
    if (stripos($cat, 'BUAT_BARU:') === 0) {
        $newCat = expTitleCase(trim(substr($cat, 10)));
        return !empty($newCat) ? $newCat : 'Lainnya';
    }
    return in_array($cat, $categories) ? $cat : expTitleCase($cat);
}

function expGetBizCategory($desc, $pdo, $companyId, $endpoint, $apiKey, $model) {
    $stmt = $pdo->prepare("SELECT constants_id, category_name FROM ci_erp_constants WHERE type='expense_type' AND (company_id=? OR company_id=0) ORDER BY constants_id ASC LIMIT 50");
    $stmt->execute([$companyId]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    if (empty($rows)) {
        // Tidak ada kategori sama sekali — buat baru
        return expCreateBizCategory($pdo, $companyId, $desc);
    }
    $catList = implode(', ', array_column($rows, 'category_name'));
    $prompt  = "Tentukan kategori pengeluaran bisnis untuk: \"$desc\"\n"
             . "Pilih SATU dari: $catList\n"
             . "Jika tidak ada yang cocok sama sekali, jawab: BUAT_BARU:<nama kategori baru yang sesuai>\n"
             . "Jawab HANYA nama kategori atau BUAT_BARU:<nama>.";
    $body = json_encode(['model'=>$model,'messages'=>[['role'=>'user','content'=>$prompt]],'max_tokens'=>30,'temperature'=>0.1]);
    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [CURLOPT_POST=>true,CURLOPT_RETURNTRANSFER=>true,
        CURLOPT_HTTPHEADER=>['Content-Type: application/json','Authorization: Bearer '.$apiKey],
        CURLOPT_POSTFIELDS=>$body,CURLOPT_TIMEOUT=>15]);
    $raw  = curl_exec($ch); curl_close($ch);
    $data = json_decode($raw, true);
    $cat  = trim($data['choices'][0]['message']['content'] ?? '');
    logIt("BIZ CAT AI response: $cat");

    // Cek apakah AI minta buat kategori baru
    if (stripos($cat, 'BUAT_BARU:') === 0) {
        $newCatName = trim(substr($cat, 10));
        if (!empty($newCatName)) {
            return expCreateBizCategory($pdo, $companyId, $newCatName);
        }
    }

    // Cari di list yang ada
    foreach ($rows as $r) {
        if (strcasecmp($r['category_name'], $cat) === 0) return (int)$r['constants_id'];
    }

    // Partial match
    foreach ($rows as $r) {
        if (stripos($r['category_name'], $cat) !== false || stripos($cat, $r['category_name']) !== false) {
            return (int)$r['constants_id'];
        }
    }

    // Tidak cocok sama sekali — buat kategori baru
    return expCreateBizCategory($pdo, $companyId, $cat ?: $desc);
}

function expTitleCase($str) {
    // Tiap kata huruf pertama kapital: "lain-lain" -> "Lain-Lain", "makan & minum" -> "Makan & Minum"
    $str   = mb_strtolower(trim($str), 'UTF-8');
    $words = preg_split('/(\s+|(?<=-)|(?=-)|(?<=&)|(?=&))/', $str, -1, PREG_SPLIT_NO_EMPTY | PREG_SPLIT_DELIM_CAPTURE);
    $result = '';
    foreach ($words as $word) {
        if (preg_match('/^[a-z]/u', $word)) {
            $result .= mb_strtoupper(mb_substr($word, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($word, 1, null, 'UTF-8');
        } else {
            $result .= $word;
        }
    }
    return $result;
}

function expCreateBizCategory($pdo, $companyId, $catName) {
    $catName = expTitleCase($catName);

    // Cek apakah sudah ada (case insensitive)
    $stmt = $pdo->prepare("SELECT constants_id FROM ci_erp_constants WHERE type='expense_type' AND company_id=? AND category_name=? LIMIT 1");
    $stmt->execute([$companyId, $catName]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($existing) return (int)$existing['constants_id'];

    // Insert kategori baru
    $pdo->prepare("INSERT INTO ci_erp_constants (company_id, type, category_name, created_at) VALUES (?, 'expense_type', ?, NOW())")
        ->execute([$companyId, $catName]);
    $newId = (int)$pdo->lastInsertId();
    logIt("BIZ CAT CREATED: '$catName' id=$newId");
    return $newId;
}

function expGetDefaultAccount($pdo, $companyId) {
    $stmt = $pdo->prepare("SELECT account_id FROM ci_finance_accounts WHERE company_id=? ORDER BY account_id ASC LIMIT 1");
    $stmt->execute([$companyId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ? (int)$row['account_id'] : 1;
}

function expGetDefaultPaymentMethod($pdo, $companyId) {
    $stmt = $pdo->prepare("SELECT constants_id FROM ci_erp_constants WHERE type='payment_method' AND (company_id=? OR company_id=0) AND category_name LIKE '%Bank%' LIMIT 1");
    $stmt->execute([$companyId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) return (int)$row['constants_id'];
    $stmt = $pdo->prepare("SELECT constants_id FROM ci_erp_constants WHERE type='payment_method' AND (company_id=? OR company_id=0) ORDER BY constants_id ASC LIMIT 1");
    $stmt->execute([$companyId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ? (int)$row['constants_id'] : 1;
}

function expGetCompanyId($pdo, $userId) {
    $stmt = $pdo->prepare("SELECT company_id, user_type FROM ci_users WHERE user_id=? LIMIT 1");
    $stmt->execute([$userId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) return 1;
    return ($row['user_type'] === 'staff') ? (int)$row['company_id'] : (int)$userId;
}

function expInsertPersonal($pdo, $userId, $items, $endpoint, $apiKey, $model) {
    $date = date('Y-m-d'); $results = [];
    foreach ($items as $item) {
        $cat = expGetPersonalCategory($item['desc'], $endpoint, $apiKey, $model);
        $pdo->prepare("INSERT INTO ci_personal_expenses (user_id,amount,expense_date,category,description,payment_method,is_recurring,created_at) VALUES (?,?,?,?,?,'cash',0,NOW())")
            ->execute([$userId, $item['amount'], $date, $cat, $item['desc']]);
        $results[] = ['desc'=>$item['desc'],'amount'=>$item['amount'],'category'=>$cat];
    }
    return $results;
}

function expInsertBiz($pdo, $userId, $items, $endpoint, $apiKey, $model) {
    // Hardcode nilai default dari data existing di DB
    $companyId     = 2;   // company_id dari ci_finance_transactions
    $accountId     = 22;  // account_id default dari data existing
    $paymentMethod = 95;  // payment_method_id default dari data existing
    $date          = date('Y-m-d');
    $createdAt     = date('d-m-Y H:i:s'); // format sesuai DB: "31-03-2026 02:16:24"
    $results       = [];
    logIt("BIZ: userId=$userId companyId=$companyId accountId=$accountId payMethod=$paymentMethod");
    foreach ($items as $item) {
        try {
            $catId = expGetBizCategory($item['desc'], $pdo, $companyId, $endpoint, $apiKey, $model);
            $stmtCat = $pdo->prepare("SELECT category_name FROM ci_erp_constants WHERE constants_id=? LIMIT 1");
            $stmtCat->execute([$catId]);
            $catName = $stmtCat->fetchColumn() ?: 'Lainnya';
            logIt("BIZ INSERT: desc={$item['desc']} amount={$item['amount']} catId=$catId catName=$catName createdAt=$createdAt");
            $pdo->prepare("INSERT INTO ci_finance_transactions (company_id,staff_id,account_id,transaction_date,transaction_type,entity_id,entity_type,entity_category_id,description,amount,dr_cr,payment_method_id,created_at) VALUES (?,?,?,?,'expense',?,'payee',?,?,?,'dr',?,?)")
                ->execute([$companyId,$userId,$accountId,$date,$userId,$catId,$item['desc'],$item['amount'],$paymentMethod,$createdAt]);
            logIt("BIZ INSERT OK id=".$pdo->lastInsertId());
            $pdo->prepare("UPDATE ci_finance_accounts SET account_balance=account_balance-? WHERE account_id=? AND company_id=?")
                ->execute([$item['amount'],$accountId,$companyId]);
            $results[] = ['desc'=>$item['desc'],'amount'=>$item['amount'],'category'=>$catName];
        } catch (Exception $e) {
            logIt("BIZ INSERT ERROR: ".$e->getMessage());
        }
    }
    return $results;
}

function expFmt($amount) { return 'Rp'.number_format($amount,0,',','.'); }

function expBuildConfirm($results, $type) {
    $total = array_sum(array_column($results,'amount'));
    // Tautan hanya untuk keuangan BISNIS. Rute keuangan pribadi (erp/personal-expense)
    // sudah dihapus, jadi untuk jenis 'pribadi' tidak dikirim tautan sama sekali.
    $url   = ($type==='bisnis') ? 'https://istanakomputer.com/HRIS/erp/expense-list' : '';
    $icon  = ($type==='bisnis') ? '💼' : '🏠';
    $msg   = "✅ *Tersimpan! ($icon ".ucfirst($type).")*\n".str_repeat('─',25)."\n";
    foreach ($results as $r) { $msg .= "• {$r['desc']} — ".expFmt($r['amount'])."\n  📂 {$r['category']}\n"; }
    if (count($results)>1) { $msg .= str_repeat('─',25)."\n💰 *Total: ".expFmt($total)."*\n"; }
    if ($url !== '') { $msg .= "\n📊 ".$url; }
    return $msg;
}

function expCheckDuplicate($pdo, $userId, $items) {
    $today = date('Y-m-d'); $dupes = [];
    foreach ($items as $item) {
        $keyword = '%'.explode(' ', trim($item['desc']))[0].'%';
        $stmt = $pdo->prepare("SELECT expense_id,description,amount,category FROM ci_personal_expenses WHERE user_id=? AND amount=? AND expense_date=? AND description LIKE ? LIMIT 1");
        $stmt->execute([$userId, $item['amount'], $today, $keyword]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($existing) $dupes[] = ['new'=>$item,'existing'=>$existing];
    }
    return $dupes;
}

function expSavePending($pdo, $phone, $items, $key='expense_items') {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS bot_wa_pending (id INT AUTO_INCREMENT PRIMARY KEY, phone VARCHAR(30) NOT NULL, pending_key VARCHAR(50) NOT NULL, payload TEXT NOT NULL, created_at DATETIME DEFAULT NOW(), UNIQUE KEY uq_phone_key (phone,pending_key)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        $pdo->prepare("INSERT INTO bot_wa_pending (phone,pending_key,payload) VALUES (?,?,?) ON DUPLICATE KEY UPDATE payload=VALUES(payload),created_at=NOW()")
            ->execute([$phone,$key,json_encode($items)]);
        logIt("PENDING SAVE OK key=$key phone=$phone");
    } catch (Exception $e) {
        logIt("PENDING SAVE ERROR: ".$e->getMessage());
    }
}

function expGetPending($pdo, $phone, $key) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS bot_wa_pending (id INT AUTO_INCREMENT PRIMARY KEY, phone VARCHAR(30) NOT NULL, pending_key VARCHAR(50) NOT NULL, payload TEXT NOT NULL, created_at DATETIME DEFAULT NOW(), UNIQUE KEY uq_phone_key (phone,pending_key)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        // Auto-expire: pending lebih dari 30 menit dianggap kadaluarsa (cegah bot loop
        // menunggu jawaban lama). PENGECUALIAN: `sewa_type` adalah preferensi pelanggan
        // (pribadi/perusahaan), bukan pertanyaan yang menunggu jawaban. Dulu kunci ini
        // ikut terhapus setelah 30 menit sehingga pelanggan yang sudah memilih "pribadi"
        // ditanya ulang "pribadi atau perusahaan?" di tengah obrolan (laporan 24 Okt 2026).
        if ($key !== 'sewa_type') {
            $pdo->prepare("DELETE FROM bot_wa_pending WHERE phone=? AND pending_key=? AND created_at < NOW() - INTERVAL 30 MINUTE")
                ->execute([$phone,$key]);
        }
        $stmt = $pdo->prepare("SELECT payload FROM bot_wa_pending WHERE phone=? AND pending_key=?");
        $stmt->execute([$phone,$key]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        logIt("PENDING GET key=$key phone=$phone found=".($row?'YES':'NO'));
        return $row ? json_decode($row['payload'],true) : null;
    } catch (Exception $e) {
        logIt("PENDING GET ERROR: ".$e->getMessage());
        return null;
    }
}

function expClearPending($pdo, $phone, $key) {
    try { $pdo->prepare("DELETE FROM bot_wa_pending WHERE phone=? AND pending_key=?")->execute([$phone,$key]); }
    catch (Exception $e) {}
}

// ── Ekstraksi URL Media dari Webhook Payload (Wablas, Fonnte, WA Cloud, dll) ──
function extractMediaUrlFromPayload($data) {
    if (!empty($data['file']) && is_string($data['file']) && filter_var($data['file'], FILTER_VALIDATE_URL)) {
        return $data['file'];
    }
    if (!empty($data['url']) && is_string($data['url']) && filter_var($data['url'], FILTER_VALIDATE_URL)) {
        return $data['url'];
    }
    if (!empty($data['fileUrl']) && is_string($data['fileUrl']) && filter_var($data['fileUrl'], FILTER_VALIDATE_URL)) {
        return $data['fileUrl'];
    }
    if (!empty($data['media']) && is_string($data['media']) && filter_var($data['media'], FILTER_VALIDATE_URL)) {
        return $data['media'];
    }
    if (!empty($data['image']['url']) && filter_var($data['image']['url'], FILTER_VALIDATE_URL)) {
        return $data['image']['url'];
    }
    return '';
}

// ── Pembacaan Gambar Scan / Foto Dokumen / Laptop / Spesifikasi via OCR & Vision ──
function botReadImageAndExtractText($imageUrl, $cfg = []) {
    if (empty($imageUrl)) {
        return '';
    }

    logIt("BOT IMAGE READ: Mulai mendownload gambar dari $imageUrl");

    // 1. Download image content via cURL
    $ch = curl_init($imageUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS      => 5,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0,
        CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)'
    ]);
    $rawImage = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $contentType = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    $curlErr  = curl_error($ch);
    curl_close($ch);

    if ($httpCode !== 200 || empty($rawImage)) {
        logIt("BOT IMAGE READ: Gagal download gambar (HTTP $httpCode, err=$curlErr)");
        return '';
    }

    $imgSize = strlen($rawImage);
    logIt("BOT IMAGE READ: Gambar berhasil didownload, ukuran: " . round($imgSize / 1024, 1) . " KB, MIME: $contentType");

    // Tentukan MIME type
    if (empty($contentType) || strpos($contentType, 'image/') === false) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $detectedMime = finfo_buffer($finfo, $rawImage);
        finfo_close($finfo);
        $mime = !empty($detectedMime) ? $detectedMime : 'image/jpeg';
    } else {
        $mime = explode(';', $contentType)[0];
    }

    // Jika ukuran gambar > 1MB, resize menggunakan GD jika tersedia agar pengiriman cepat
    if ($imgSize > 1024 * 1024 && extension_loaded('gd')) {
        try {
            $srcImg = @imagecreatefromstring($rawImage);
            if ($srcImg !== false) {
                $w = imagesx($srcImg);
                $h = imagesy($srcImg);
                $maxDim = 1600;
                if ($w > $maxDim || $h > $maxDim) {
                    if ($w >= $h) {
                        $newW = $maxDim;
                        $newH = (int)($h * ($maxDim / $w));
                    } else {
                        $newH = $maxDim;
                        $newW = (int)($w * ($maxDim / $h));
                    }
                    $dstImg = imagecreatetruecolor($newW, $newH);
                    imagecopyresampled($dstImg, $srcImg, 0, 0, 0, 0, $newW, $newH, $w, $h);
                    ob_start();
                    imagejpeg($dstImg, null, 82);
                    $compressed = ob_get_clean();
                    imagedestroy($dstImg);
                    if (!empty($compressed)) {
                        $rawImage = $compressed;
                        $mime = 'image/jpeg';
                        logIt("BOT IMAGE READ: Gambar di-resize ke {$newW}x{$newH}, ukuran baru: " . round(strlen($rawImage)/1024, 1) . " KB");
                    }
                }
                imagedestroy($srcImg);
            }
        } catch (\Throwable $t) {
            logIt("BOT IMAGE READ RESIZE WARNING: " . $t->getMessage());
        }
    }

    $base64Image = 'data:' . $mime . ';base64,' . base64_encode($rawImage);

    // 0. STRATEGI UTAMA (Owner 6 Des 2026): DeepSeek berbayar.
    // deepseek-chat = teks saja; yang bisa melihat gambar adalah model `deepseek-flash`
    // (multimodal, input gambar dihitung token biasa). Kunci memakai providers.deepseek.api_key.
    $dsCfg      = $cfg['providers']['deepseek'] ?? [];
    $dsKey      = trim((string) ($dsCfg['api_key'] ?? ''));
    $dsEndpoint = !empty($dsCfg['endpoint']) ? $dsCfg['endpoint'] : 'https://api.deepseek.com/v1/chat/completions';
    $dsModel    = !empty($dsCfg['vision_model']) ? $dsCfg['vision_model'] : 'deepseek-flash';
    if (!empty($dsKey)) {
        logIt("BOT IMAGE READ: Mencoba membaca gambar menggunakan DeepSeek Vision ($dsModel)...");
        $dsText = callDeepSeekVision($base64Image, $dsEndpoint, $dsKey, $dsModel);
        if (!empty($dsText)) {
            logIt("BOT IMAGE READ: Sukses via DeepSeek Vision (" . strlen($dsText) . " chars)");
            return $dsText;
        }
    }

    // 1. Strategi Utama: 9router Vision In-House VPS (100% Free & Cepat)
    $nineEndpoint = $cfg['providers']['ninerouter']['endpoint'] ?? 'http://103.197.189.173:20129/v1/chat/completions';
    $nineKey      = $cfg['providers']['ninerouter']['api_key'] ?? 'sk-f6c36293801b3be8-vsmqo7-68cffaee';
    logIt("BOT IMAGE READ: Mencoba membaca gambar menggunakan 9router Vision VPS (Free)...");
    $nineText = callNineRouterVision($base64Image, $nineEndpoint, $nineKey);
    if (!empty($nineText)) {
        logIt("BOT IMAGE READ: Sukses via 9router Vision (" . strlen($nineText) . " chars)");
        return $nineText;
    }

    // 2. Strategi Fallback 1: Cek apakah ada Gemini Vision di konfigurasi
    $geminiKey = $cfg['providers']['gemini']['api_key'] ?? '';
    if (!empty($geminiKey)) {
        logIt("BOT IMAGE READ: Mencoba membaca gambar menggunakan Google Gemini Vision...");
        $geminiText = callGeminiVision($geminiKey, $rawImage, $mime);
        if (!empty($geminiText)) {
            logIt("BOT IMAGE READ: Sukses via Gemini Vision (" . strlen($geminiText) . " chars)");
            return $geminiText;
        }
    }

    // 3. Strategi B: Cek apakah ada OpenAI Vision di konfigurasi
    $openaiKey = $cfg['providers']['openai']['api_key'] ?? '';
    if (!empty($openaiKey)) {
        logIt("BOT IMAGE READ: Mencoba membaca gambar menggunakan OpenAI Vision...");
        $openaiText = callOpenAIVision($openaiKey, $base64Image);
        if (!empty($openaiText)) {
            logIt("BOT IMAGE READ: Sukses via OpenAI Vision (" . strlen($openaiText) . " chars)");
            return $openaiText;
        }
    }

    // 4. Strategi C: Ekstraksi Cepat via High-Accuracy OCR Engine (OCR.Space)
    logIt("BOT IMAGE READ: Membaca teks gambar via OCR Space Engine...");
    $ocrText = callOcrSpaceApi($base64Image);
    if (!empty($ocrText)) {
        logIt("BOT IMAGE READ: Sukses via OCR Engine (" . strlen($ocrText) . " chars)");
        return $ocrText;
    }

    logIt("BOT IMAGE READ: Tidak ada teks yang berhasil diekstrak dari gambar.");
    return '';
}

// ── Ekstraksi Teks Gambar Menggunakan OCR.Space Engine ──
function callOcrSpaceApi($base64Image) {
    $apiKey = 'helloworld';
    $endpoint = 'https://api.ocr.space/parse/image';
    
    // Coba dengan OCREngine 1 & scale true
    $postData = [
        'apikey'            => $apiKey,
        'base64Image'       => $base64Image,
        'language'          => 'ind',
        'isOverlayRequired' => 'false',
        'OCREngine'         => '1',
        'scale'             => 'true',
        'detectOrientation' => 'true'
    ];

    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query($postData),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 25,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0
    ]);
    $res = curl_exec($ch);
    $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http === 200 && !empty($res)) {
        $json = json_decode($res, true);
        if (!empty($json['ParsedResults'][0]['ParsedText'])) {
            return trim($json['ParsedResults'][0]['ParsedText']);
        }
    }

    // Fallback: coba OCREngine 2 jika Engine 1 belum ada hasil
    $postData['OCREngine'] = '2';
    $postData['language'] = 'eng';
    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query($postData),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 25,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0
    ]);
    $res = curl_exec($ch);
    $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http === 200 && !empty($res)) {
        $json = json_decode($res, true);
        if (!empty($json['ParsedResults'][0]['ParsedText'])) {
            return trim($json['ParsedResults'][0]['ParsedText']);
        }
    }

    return '';
}

// ── 9router Multimodal Vision API (100% Free In-House VPS) ──
function callDeepSeekVision($base64DataUrl, $endpoint, $apiKey, $model = 'deepseek-flash') {
    if (empty($endpoint) || empty($apiKey)) return '';

    $prompt = "Kamu adalah sistem AI Vision & OCR profesional untuk toko komputer & IT (Istana Komputer).\n"
            . "WAJIB: baris PERTAMA jawaban harus tepat salah satu dari: KATEGORI: TRANSFER / KATEGORI: IDENTITAS / KATEGORI: LAPTOP / KATEGORI: LAINNYA.\n"
            . "Pilih TRANSFER hanya jika gambar benar-benar screenshot/struk bukti pembayaran (m-banking, e-wallet, QRIS, ATM).\n"
            . "Jangan pernah menulis kata 'bukti transfer' untuk gambar yang bukan bukti pembayaran.\n"
            . "Baca angka, nominal, tanggal, nama, dan nomor rekening dengan SANGAT TELITI sesuai yang tertulis di gambar. Jika ada bagian buram/terpotong, tulis 'TIDAK TERBACA' (jangan mengarang). Gunakan teks biasa tanpa tanda bintang markdown.\n"
            . "Setelah baris kategori, tampilkan rincian ringkas (Bahasa Indonesia):\n"
            . "1. TRANSFER:\n"
            . "- TIPE: BUKTI_TRANSFER\n"
            . "- BANK/E-WALLET PENGIRIM:\n"
            . "- BANK/E-WALLET TUJUAN:\n"
            . "- NAMA PENGIRIM:\n"
            . "- NAMA PENERIMA:\n"
            . "- NOMOR REKENING TUJUAN:\n"
            . "- NOMINAL:\n"
            . "- TANGGAL & WAKTU:\n"
            . "- STATUS:\n"
            . "- NO REFERENSI / ID TRANSAKSI:\n"
            . "2. IDENTITAS/SYARAT SEWA (KTP/SIM/NPWP/NIB/surat instansi): nama, NIK, alamat, instansi, keperluan.\n"
            . "3. LAPTOP/SPESIFIKASI/SCREENSHOT ERROR/NOTA: transkripsikan teks, merk, prosesor, RAM, SSD/HDD, seri model, pesan error.\n"
            . "4. FOTO PRODUK/LAINNYA: sebutkan objek yang terlihat dan pertanyaan yang mungkin dimaksud.";

    $payload = [
        'model'       => $model,
        'messages'    => [[
            'role'    => 'user',
            'content' => [
                ['type' => 'text', 'text' => $prompt],
                ['type' => 'image_url', 'image_url' => ['url' => $base64DataUrl]],
            ],
        ]],
        // deepseek-flash memakai token "berpikir" (reasoning) sebelum menjawab.
        // Dengan 1200 token, jawaban sering terpotong/habis (finish_reason=length,
        // content kosong/terpotong) -> bot mengira gambar tak terbaca. 3000 aman.
        'max_tokens'  => 3000,
        'temperature' => 0.1,
        'stream'      => false,
    ];

    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 90,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $res     = curl_exec($ch);
    $http    = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $curlErr = curl_error($ch);
    curl_close($ch);

    if ($http !== 200 || empty($res)) {
        logIt("DEEPSEEK VISION: gagal (http=$http err=$curlErr) " . substr((string)$res, 0, 160));
        return '';
    }
    $json = json_decode($res, true);
    $text = trim($json['choices'][0]['message']['content'] ?? '');
    if ($text === '' && !empty($json['choices'][0]['message']['reasoning_content'])) {
        logIt('DEEPSEEK VISION: content kosong (habis di reasoning) — cek max_tokens/model');
    }
    if ($text !== '') {
        logIt("DEEPSEEK VISION: berhasil dengan model $model (" . strlen($text) . " chars)");
    }
    return $text;
}

function callNineRouterVision($base64DataUrl, $endpoint = '', $apiKey = '') {
    if (empty($endpoint)) {
        $endpoint = 'http://103.197.189.173:20129/v1/chat/completions';
    }
    if (empty($apiKey)) {
        $apiKey = 'sk-f6c36293801b3be8-vsmqo7-68cffaee';
    }

    // Model vision gratis 9router secara berurutan (prioritaskan model free).
    // 6 Des 2026: VISION_OCR combo & oc/*free sedang mati (403 / free-limit),
    // nemotron VL terbukti membaca gambar dengan baik -> taruh paling depan.
    $models = ['nv/nvidia/nemotron-3.5-super-vl-120b-a12b', 'VISION_OCR', 'oc/nemotron-3.5-super-vl-free', 'oc/glm-5.3-flash-free', 'oc/mimo-v2.6-flash-free', 'oc/deepseek-v4.1-flash-free'];

    $prompt = "Kamu adalah sistem AI Vision & OCR profesional untuk toko komputer & IT (Istana Komputer).\n"
            . "WAJIB: baris PERTAMA jawaban harus tepat salah satu dari: KATEGORI: TRANSFER / KATEGORI: IDENTITAS / KATEGORI: LAPTOP / KATEGORI: LAINNYA (TRANSFER hanya untuk screenshot/struk bukti pembayaran).\n"
            . "Tugasmu: Analisis gambar/dokumen ini dengan sangat teliti dan rinci:\n\n"
            . "1. BUKTI TRANSFER / PEMBAYARAN BANK / E-WALLET / QRIS:\n"
            . "Jika gambar adalah bukti transfer (BCA, Mandiri, BRI, BNI, BSI, CIMB, Jago, Seabank, Blu, QRIS, Dana, OVO, Gopay, ShopeePay, dll), ekstrak informasi berikut:\n"
            . "- TIPE: BUKTI_TRANSFER\n"
            . "- BANK/E-WALLET PENGIRIM: (nama bank/aplikasi pengirim)\n"
            . "- BANK/E-WALLET TUJUAN: (nama bank tujuan atau QRIS)\n"
            . "- NAMA PENGIRIM: (nama pemilik rekening asal jika ada)\n"
            . "- NAMA PENERIMA: (nama tujuan transfer, misal ISTANA KOMPUTER / RIDWAN / dll)\n"
            . "- NOMOR REKENING TUJUAN: (nomor rekening jika ada)\n"
            . "- NOMINAL: (jumlah uang Rp yang ditransfer)\n"
            . "- TANGGAL & WAKTU: (tanggal dan jam transaksi)\n"
            . "- STATUS: (BERHASIL / SUKSES / PENDING / GAGAL)\n"
            . "- NO REFERENSI / ID TRANSAKSI: (kode jurnal atau no referensi)\n\n"
            . "2. DOKUMEN IDENTITAS / SYARAT SEWA (KTP/SIM/NPWP/NIB/Surat Instansi):\n"
            . "- Ekstrak nama lengkap, nomor identitas/NIK, alamat, instansi/perusahaan, dan keperluan sewa.\n\n"
            . "3. FOTO LAPTOP / SPESIFIKASI / SCREENSHOT ERROR / NOTA:\n"
            . "- Transkripsikan semua teks, merk, spesifikasi teknis (Prosesor, RAM, SSD/HDD), seri model, atau pesan error di layar.\n\n"
            . "4. FOTO PRODUK / PERTANYAAN LAIN:\n"
            . "- Jelaskan isi gambar secara faktual, ringkas, dan jelas dalam Bahasa Indonesia.";

    foreach ($models as $model) {
        $payload = [
            'model'       => $model,
            'messages'    => [
                [
                    'role'    => 'user',
                    'content' => [
                        [
                            'type' => 'text',
                            'text' => $prompt
                        ],
                        [
                            'type'      => 'image_url',
                            'image_url' => [
                                'url' => $base64DataUrl
                            ]
                        ]
                    ]
                ]
            ],
            'max_tokens'  => 1200,
            'temperature' => 0.1,
            // Model vision 9router = reasoning model: tanpa ini seluruh token habis di
            // reasoning_content -> content kosong (finish_reason=length) dan bot tidak
            // bisa membaca isi gambar sama sekali.
            'reasoning_effort' => 'none',
            'stream'      => false
        ];

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $apiKey
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 35,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0
        ]);
        $res = curl_exec($ch);
        $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($http === 200 && !empty($res)) {
            $json = json_decode($res, true);
            $text = trim($json['choices'][0]['message']['content'] ?? '');
            if (!empty($text)) {
                logIt("9ROUTER VISION: Berhasil diproses dengan model $model (" . strlen($text) . " chars)");
                return $text;
            }
        } else {
            logIt("9ROUTER VISION WARNING: Model $model mengembalikan HTTP $http (err=$curlErr), mencoba model berikutnya...");
        }
    }

    return '';
}

// ── Google Gemini Multimodal Vision API ──
function callGeminiVision($apiKey, $rawImageBytes, $mimeType = 'image/jpeg') {
    // Model yang aktif dan kompatibel dengan multimodal Google AI Studio
    $models = ['gemini-3.5-flash-lite', 'gemini-3.5-flash', 'gemini-3.1-flash-lite', 'gemini-flash-latest'];
    $prompt = "Kamu adalah sistem AI Vision & OCR profesional untuk toko komputer & IT (Istana Komputer).\n"
            . "Tugasmu: Analisis gambar/dokumen ini dengan sangat teliti dan rinci.\n\n"
            . "1. BUKTI TRANSFER / PEMBAYARAN BANK / E-WALLET / QRIS:\n"
            . "Jika gambar adalah bukti transfer (BCA, Mandiri, BRI, BNI, BSI, CIMB, Jago, Seabank, Blu, QRIS, Dana, OVO, Gopay, ShopeePay, dll), ekstrak informasi berikut:\n"
            . "- TIPE: BUKTI_TRANSFER\n"
            . "- BANK/E-WALLET PENGIRIM: (nama bank/aplikasi pengirim)\n"
            . "- BANK/E-WALLET TUJUAN: (nama bank tujuan atau QRIS)\n"
            . "- NAMA PENGIRIM: (nama pemilik rekening asal jika ada)\n"
            . "- NAMA PENERIMA: (nama tujuan transfer, misal ISTANA KOMPUTER / RIDWAN / dll)\n"
            . "- NOMOR REKENING TUJUAN: (nomor rekening jika ada)\n"
            . "- NOMINAL: (jumlah uang Rp yang ditransfer)\n"
            . "- TANGGAL & WAKTU: (tanggal dan jam transaksi)\n"
            . "- STATUS: (BERHASIL / SUKSES / PENDING / GAGAL)\n"
            . "- NO REFERENSI / ID TRANSAKSI: (kode jurnal atau no referensi)\n\n"
            . "2. BUKAN BUKTI TRANSFER (Spesifikasi Laptop, Struk/Nota, KTP/Dokumen, Foto Kerusakan/Error, Produk):\n"
            . "- Transkripsikan semua teks, merk, spesifikasi teknis, atau keterangan penting yang terbaca pada gambar dengan jelas dan rapi.";

    $payload = [
        'contents' => [
            [
                'parts' => [
                    ['text' => $prompt],
                    [
                        'inline_data' => [
                            'mime_type' => $mimeType,
                            'data'      => base64_encode($rawImageBytes)
                        ]
                    ]
                ]
            ]
        ],
        'generationConfig' => [
            'temperature'     => 0.1,
            'maxOutputTokens' => 1000
        ]
    ];
    $jsonPayload = json_encode($payload);

    foreach ($models as $model) {
        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . urlencode($apiKey);
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $jsonPayload,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0
        ]);
        $res = curl_exec($ch);
        $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($http === 200 && !empty($res)) {
            $json = json_decode($res, true);
            $outText = trim($json['candidates'][0]['content']['parts'][0]['text'] ?? '');
            if (!empty($outText)) {
                logIt("GEMINI VISION: Berhasil diproses dengan model $model");
                return $outText;
            }
        } else {
            logIt("GEMINI VISION WARNING: Model $model mengembalikan HTTP $http");
        }
    }
    return '';
}

// ── OpenAI Multimodal Vision API ──
function callOpenAIVision($apiKey, $base64DataUrl) {
    $url = 'https://api.openai.com/v1/chat/completions';
    $payload = [
        'model' => 'gpt-4o-mini',
        'messages' => [
            [
                'role' => 'user',
                'content' => [
                    [
                        'type' => 'text',
                        'text' => "Baca dan transkripsikan semua teks pada foto/scan ini dengan teliti. Jika berisi spesifikasi laptop atau dokumen identitas, jelaskan isinya secara ringkas dan akurat."
                    ],
                    [
                        'type' => 'image_url',
                        'image_url' => [
                            'url' => $base64DataUrl
                        ]
                    ]
                ]
            ]
        ],
        'max_tokens' => 600,
        'temperature' => 0.2
    ];

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($payload),
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey
        ],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => 0
    ]);
    $res = curl_exec($ch);
    $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($http === 200 && !empty($res)) {
        $json = json_decode($res, true);
        return trim($json['choices'][0]['message']['content'] ?? '');
    }
    return '';
}
