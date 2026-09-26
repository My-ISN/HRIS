<?php

namespace App\Controllers\Erp;

use App\Models\UsersModel;
use App\Models\SystemModel;
use PDO;
use Exception;
use DateTime;
use stdClass;
use PDOException;
use Predis;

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
                'deepseek' => ['api_key' => '', 'model' => 'deepseek-chat',         'endpoint' => 'https://api.deepseek.com/v1/chat/completions'],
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

        foreach (['groq', 'openai', 'gemini', 'deepseek'] as $prov) {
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


    public function webhook()
    {
        // Define global variables as local variables in this method
        $ADMIN_PHONES = array('6281210846420');
        $EXPENSE_PHONES = array();

        // Memproses 1 pesan bisa lama (AI + retry + kirim WA). Tanpa ini PHP dapat berhenti di ~30 detik (max_execution_time)
        // sebelum balasan terkirim -> pelanggan tidak dibalas tanpa keterangan.
        ignore_user_abort(true);
        @set_time_limit(170);
        $GLOBALS['BOT_T0'] = microtime(true); // untuk log durasi pemrosesan
        
        try {
            $pdo = connectDB();
        } catch (\Exception $e) {
            logIt("DATABASE CONNECTION ERROR in webhook: " . $e->getMessage());
            $this->response->setStatusCode(500);
            return $this->response->setJSON(['error' => 'Database connection failed']);
        }

        // ===== MAIN LOGIC =====
// ===== MAIN =====
$cfg = botLoadConfig();

if (isset($_GET['log']) && $_GET['log'] === WEBHOOK_SECRET) {
    header('Content-Type: text/plain; charset=utf-8');
    $lines = file_exists(LOG_FILE) ? file(LOG_FILE) : array();
    echo implode('', array_slice($lines, -500));
    exit;
}

// Diagnosa nomor: ?debug=SECRET&phone=08xxxxxxxxxx  -> menampilkan filter mana yang membuat bot diam + log terkait nomor itu
if (isset($_GET['debug']) && $_GET['debug'] === WEBHOOK_SECRET) {
    header('Content-Type: text/plain; charset=utf-8');
    $dbgPhone = normalizePhone($_GET['phone'] ?? '');
    if ($dbgPhone === '') {
        echo "Pemakaian: (URL webhook)?debug=SECRET&phone=08xxxxxxxxxx\n";
        exit;
    }
    echo botWhyIgnored($pdo, $dbgPhone, $cfg, $ADMIN_PHONES);
    exit;
}

if (($_GET['secret'] ?? '') !== WEBHOOK_SECRET) {
    @http_response_code(403); exit('Forbidden');
}

// Catatan: cek bot_active dilakukan setelah parsing nomor pengirim,
// agar admin tetap bisa kirim perintah play/pause meski bot sedang off.

$raw  = file_get_contents('php://input');
logIt("RAW: ".substr($raw, 0, 2000));
$data = json_decode($raw, true);
if (!$data) { @http_response_code(200); exit('OK'); }

$phone    = normalizePhone($data['phone'] ?? '');
$type     = strtolower($data['messageType'] ?? '');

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

// Deteksi berkas (gambar/dokumen/video) secara longgar: tipe pesan, field media, atau teks berupa nama/URL berkas
$hasFile   = !empty($data['file']) || !empty($data['url']);
$mediaInfo = botDetectMedia($data, $type, $text);
if ($mediaInfo['is']) {
    $hasFile = true;
    $newType = ($mediaInfo['kind'] === 'image') ? 'image' : 'document';   // dokumen/video/lainnya diperlakukan sebagai "berkas"
    if ($newType !== $type) {
        logIt("MEDIA DETECT: berkas terdeteksi via {$mediaInfo['via']} (kind={$mediaInfo['kind']}); type '$type' -> '$newType'");
        $type = $newType;
    }
    if (preg_match('~^(https?://\S+|[\w\-. ()]+\.(jpe?g|png|webp|gif|pdf|docx?|xlsx?|pptx?|zip|rar|mp4|mov))$~i', trim($text))) {
        $text = '';   // teks hanya nama/URL berkas, bukan keterangan pelanggan
    }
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

logIt("phone=$phone type=$type isGroup=".($isGroup?'true':'false')." msg=".substr($text, 0, 80));

$isLocation = ($type === 'location') || 
                   (stripos($text, 'maps.google.com') !== false || 
                    stripos($text, 'google.com/maps') !== false || 
                    stripos($text, 'maps.app.goo.gl') !== false || 
                    stripos($text, 'goo.gl/maps') !== false);
if ($isLocation) {
    $locData = parseLocation($data);
    if ($locData) {
        $text = locationToText($locData);
        logIt("LOCATION parsed: lat={$locData['lat']} lng={$locData['lng']}");
    } else {
        logIt("LOCATION: gagal parse koordinat");
        @http_response_code(200); exit('OK');
    }
    // Simpan data koordinat mentah ke pending agar bisa dipakai di handler lokasi
    $GLOBALS['_locRaw'] = $locData;
}

// -- Deteksi alamat TEKS (bukan share-location) -- akan di-geocode di bawah --
$isAddressText = (!$isLocation) && looksLikeFullAddress($text);

// Perluas tipe yang diterima: text, image, document, audio, voice, ptt, product, order, interactive
$allowedTypes = ['text', 'image', 'document', 'audio', 'voice', 'ptt', 'product', 'order', 'interactive'];

// ── Deteksi gambar tanpa caption = kemungkinan bukti transfer ──────────────
$isImageNoCaption = (($type === 'image' || $type === 'document') && $text === '');   // gambar ATAU dokumen tanpa keterangan
if ($isImageNoCaption) {
    $text = '[GAMBAR_DIKIRIM]';
    logIt("IMAGE without caption detected — treating as possible bukti transfer");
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
    @http_response_code(200); exit('OK');
}

if ((!$isLocation && !in_array($type, $allowedTypes)) || (empty($text) && !$isImageNoCaption) || $isGroup) {
    if ($isGroup) {
        logIt("SKIP: Pesan grup diabaikan");
    } else {
        $keys = implode(', ', array_keys($data));
        logIt("SKIP: Tipe '$type' tidak didukung atau teks kosong. Keys tersedia: [$keys]. Text: " . substr($text, 0, 50));
    }
    @http_response_code(200); exit('OK');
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

    // --- DEDUPLICATION OF WEBHOOK RETRIES ---
    $msgId = $data['id'] ?? $data['message_id'] ?? $data['msg_id'] ?? null;
    if ($msgId) {
        $pdo->exec("CREATE TABLE IF NOT EXISTS bot_processed_messages (
            id VARCHAR(100) PRIMARY KEY,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

        // Kolom done: 0 = belum selesai diproses, 1 = selesai. Dulu pesan ditandai "sudah diproses" SEBELUM dibalas,
        // sehingga bila proses pertama mati/timeout, pengiriman ulang dari Wablas ditolak sebagai duplikat -> tidak ada balasan.
        // PENTING: semua langkah ini dibungkus try/catch. Bila kolom "done" tidak bisa dibuat (mis. user database tanpa hak
        // ALTER) atau terjadi error apa pun, bot TETAP memproses pesan (mode lama) dan tidak boleh berhenti diam-diam.
        $hasDone = false;
        try {
            if ($pdo->query("SHOW COLUMNS FROM bot_processed_messages LIKE 'done'")->fetch()) {
                $hasDone = true;
            } else {
                $pdo->exec("ALTER TABLE bot_processed_messages ADD COLUMN done TINYINT(1) NOT NULL DEFAULT 0");
                $hasDone = (bool) $pdo->query("SHOW COLUMNS FROM bot_processed_messages LIKE 'done'")->fetch();
            }
        } catch (\Throwable $e) {
            $hasDone = false;
            logIt("DEDUP: kolom 'done' tidak tersedia (" . $e->getMessage() . ") — memakai mode duplikat lama");
        }

        try {
            if ($hasDone) {
                $stmtCek = $pdo->prepare("SELECT done, TIMESTAMPDIFF(SECOND, created_at, NOW()) AS age FROM bot_processed_messages WHERE id = ?");
                $stmtCek->execute([$msgId]);
                $prev = $stmtCek->fetch(PDO::FETCH_ASSOC);
                if ($prev) {
                    if ((int)($prev['done'] ?? 1) === 1 || (int)($prev['age'] ?? 0) < 150) {
                        logIt("DUPLICATE WEBHOOK: Message ID $msgId (done=" . ($prev['done'] ?? '?') . ", umur=" . ($prev['age'] ?? '?') . " dtk). Exiting.");
                        @http_response_code(200); exit('OK');
                    }
                    // Percobaan sebelumnya tidak pernah selesai (proses mati / timeout) -> proses ulang agar pelanggan tetap dibalas
                    logIt("RETRY: pesan $msgId belum selesai sejak " . $prev['age'] . " dtk lalu — diproses ulang");
                    $pdo->prepare("UPDATE bot_processed_messages SET created_at = NOW(), done = 0 WHERE id = ?")->execute([$msgId]);
                } else {
                    $pdo->prepare("INSERT INTO bot_processed_messages (id, done) VALUES (?, 0)")->execute([$msgId]);
                }
            } else {
                // Mode lama (tanpa kolom done)
                $stmtCek = $pdo->prepare("SELECT 1 FROM bot_processed_messages WHERE id = ?");
                $stmtCek->execute([$msgId]);
                if ($stmtCek->fetchColumn()) {
                    logIt("DUPLICATE WEBHOOK: Message ID $msgId already processed. Exiting.");
                    @http_response_code(200); exit('OK');
                }
                $pdo->prepare("INSERT INTO bot_processed_messages (id) VALUES (?)")->execute([$msgId]);
            }
        } catch (\Throwable $e) {
            logIt("DEDUP ERROR (diabaikan, pesan tetap diproses): " . $e->getMessage());
        }

        // Saat script selesai: tandai done=1. Bila berhenti karena FATAL/TIMEOUT: catat penyebabnya di log
        // dan (bila belum ada balasan) kirim pesan maaf ke pelanggan supaya tidak didiamkan.
        $GLOBALS['BOT_REPLIED'] = false;
        register_shutdown_function(function () use ($pdo, $msgId, $phone, $hasDone) {
            $e = error_get_last();
            $fatal = $e && in_array($e['type'], array(E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR), true);
            if ($fatal) {
                logIt("!! SCRIPT BERHENTI (fatal/timeout) saat memproses pesan dari $phone (msg $msgId): "
                      . $e['message'] . " @ " . basename($e['file']) . ":" . $e['line']);
                if (empty($GLOBALS['BOT_REPLIED'])) {
                    try {
                        $c = botLoadConfig();
                        $u = rtrim($c['wablas_url'] ?? 'https://sby.wablas.com', '/');
                        sendWA($phone, "Mohon maaf kak, balasan kami tertunda karena sistem sedang sibuk \xf0\x9f\x99\x8f Boleh kirim ulang pesannya sebentar lagi ya kak?", $c['wablas_token'] ?? '', $u);
                    } catch (\Throwable $t) {}
                }
                return; // done tetap 0 -> pengiriman ulang dari Wablas boleh diproses
            }
            if ($hasDone) {
                try { $pdo->prepare("UPDATE bot_processed_messages SET done = 1 WHERE id = ?")->execute(array($msgId)); } catch (\Throwable $t) {}
            }
        });

        // 1% chance clean up old processed messages (older than 2 days)
        if (rand(1, 100) === 1) {
            $pdo->exec("DELETE FROM bot_processed_messages WHERE created_at < DATE_SUB(NOW(), INTERVAL 2 DAY)");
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

    logIt("DB OK v3");
} catch (Exception $e) {
    logIt("DB ERROR: ".$e->getMessage());
    @http_response_code(200); exit('OK');
}

// Balas "OK" ke Wablas SEKARANG agar webhook tidak timeout / diulang / dianggap gagal (AI bisa butuh puluhan detik);
// pemrosesan dan pengiriman balasan tetap berjalan sampai selesai.
// ACK dini bersifat OPT-IN (aktifkan dengan menambahkan "early_ack": true pada konfigurasi bot). Default mati agar perilaku
// tetap seperti semula; bila diaktifkan lalu bot tidak membalas, cukup hapus pengaturan itu.
if (!empty($cfg['early_ack'])) {
    try { botAckWebhook(); } catch (\Throwable $e) { logIt("ACK DINI error (diabaikan): " . $e->getMessage()); }
}

if (!empty($cfg['trial_mode'])) {
    $allowed = $cfg['trial_numbers'] ?? array();
    if (!in_array($phone, $allowed)) {
        logIt("TRIAL MODE: $phone tidak di whitelist");
        @http_response_code(200); exit('OK');
    }
}

if ($isFromMe) {
    $cmdLower = strtolower(trim($text));
    if ($cmdLower === 'pause bot') {
        $nowStr = date('Y-m-d H:i:s');
        $pdo->prepare("INSERT INTO bot_paused_phones (phone, paused_by, status, created_at, updated_at) VALUES (?, 'admin', 'paused', ?, ?) ON DUPLICATE KEY UPDATE status='paused', created_at=VALUES(created_at), updated_at=VALUES(updated_at)")
            ->execute([$phone, $nowStr, $nowStr]);
        logIt("ADMIN MSG: bot di-pause 1 jam untuk nomor $phone");
        saveHistory($pdo, $phone, 'assistant', $text);
        @http_response_code(200); exit('OK');
    }
    if ($cmdLower === 'play bot') {
        $nowStr = date('Y-m-d H:i:s');
        $pdo->prepare("INSERT INTO bot_paused_phones (phone, paused_by, status, created_at, updated_at) VALUES (?, 'admin', 'play', ?, ?) ON DUPLICATE KEY UPDATE status='play', updated_at=VALUES(updated_at)")
            ->execute([$phone, $nowStr, $nowStr]);
        logIt("ADMIN MSG: bot diaktifkan kembali untuk nomor $phone");
        saveHistory($pdo, $phone, 'assistant', $text);
        @http_response_code(200); exit('OK');
    }

    // Simpan pesan admin ke history supaya bot bisa pelajari konteks
    if (!empty($text) && $text !== 'Pesan via katalog' && strlen($text) > 2) {
        saveHistory($pdo, $phone, 'assistant', $text);
        logIt("ADMIN MSG saved to history for $phone: " . substr($text, 0, 80));
    }
    @http_response_code(200); exit('OK');
}

// ── Perintah Admin: pause bot / play bot ───────────────────────────────
$isAdmin = in_array($phone, $ADMIN_PHONES);
if ($isAdmin && $type === 'text') {
    $cmd = strtolower(trim($text));
    if ($cmd === 'pause bot') {
        $cfg['bot_active'] = false;
        botSaveConfig($cfg);
        $token = $cfg['wablas_token'] ?? '';
        $url   = rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/');
        sendWA($phone, "⏸️ *Bot di-PAUSE.*\nBot tidak akan membalas pesan masuk sampai kamu ketik *play bot*.", $token, $url);
        logIt("ADMIN CMD: bot di-pause oleh $phone");
        @http_response_code(200); exit('OK');
    }
    if ($cmd === 'play bot') {
        $cfg['bot_active'] = true;
        botSaveConfig($cfg);
        $token = $cfg['wablas_token'] ?? '';
        $url   = rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/');
        sendWA($phone, "▶️ *Bot AKTIF kembali.*\nBot sudah mulai membalas pesan masuk.", $token, $url);
        logIt("ADMIN CMD: bot diaktifkan oleh $phone");
        @http_response_code(200); exit('OK');
    }
    if ($cmd === 'status bot') {
        $status = !empty($cfg['bot_active']) ? '✅ AKTIF' : '⏸️ PAUSE';
        $token  = $cfg['wablas_token'] ?? '';
        $url    = rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/');
        sendWA($phone, "ℹ️ *Status bot saat ini: $status*", $token, $url);
        logIt("ADMIN CMD: status bot dicek oleh $phone");
        @http_response_code(200); exit('OK');
    }
    // Admin ketik PLAY [nomor] untuk aktifkan bot untuk nomor tertentu
    if (preg_match('/^play\s+(628\d+|\+628\d+|08\d+)$/i', $cmd, $m)) {
        $targetPhone = preg_replace('/\D/', '', $m[1]);
        if (substr($targetPhone, 0, 1) === '0') $targetPhone = '62' . substr($targetPhone, 1);
        $nowStr = date('Y-m-d H:i:s');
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
        sendWA($targetPhone, "Halo kak! Admin kami sudah selesai bantu ya. Bot kami aktif kembali untuk membantu pertanyaan kakak 😊", $token, $url);
        logIt("ADMIN CMD: play untuk $targetPhone oleh $phone");
        @http_response_code(200); exit('OK');
    }
    // Admin ketik BYPASS [nomor] agar nomor itu tetap dibalas bot walau terdaftar di Quick Send / data rental / hutang
    // (berguna untuk mencoba bot dengan nomor sendiri). UNBYPASS [nomor] untuk membatalkan.
    if (preg_match('/^(bypass|unbypass)\s+(628\d+|\+628\d+|08\d+)$/i', $cmd, $m)) {
        $targetPhone = preg_replace('/\D/', '', $m[2]);
        if (substr($targetPhone, 0, 1) === '0') $targetPhone = '62' . substr($targetPhone, 1);
        $token = $cfg['wablas_token'] ?? '';
        $url   = rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/');
        if (strtolower($m[1]) === 'bypass') {
            expSavePending($pdo, $targetPhone, '1', 'bypass');
            sendWA($phone, "🔓 Nomor *{$targetPhone}* dikecualikan dari filter kontak (Quick Send / data rental / hutang). Bot akan membalas nomor ini. Ketik *unbypass {$targetPhone}* untuk membatalkan.", $token, $url);
            logIt("ADMIN CMD: bypass aktif untuk $targetPhone oleh $phone");
        } else {
            expClearPending($pdo, $targetPhone, 'bypass');
            sendWA($phone, "🔒 Bypass untuk nomor *{$targetPhone}* dibatalkan.", $token, $url);
            logIt("ADMIN CMD: bypass dibatalkan untuk $targetPhone oleh $phone");
        }
        @http_response_code(200); exit('OK');
    }
    // MODE UJI: admin ketik "tes on" agar nomornya diperlakukan seperti PELANGGAN biasa (tanya jenis sewa, tunggu pesan beruntun,
    // dll.) — supaya fitur pelanggan bisa dicoba dari nomor admin sendiri. "tes off" untuk kembali normal.
    if ($cmd === 'tes on' || $cmd === 'tes off') {
        $token = $cfg['wablas_token'] ?? '';
        $url   = rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/');
        if ($cmd === 'tes on') {
            expSavePending($pdo, $phone, '1', 'test_customer');
            sendWA($phone, "🧪 *MODE UJI aktif.* Pesanmu sekarang diperlakukan seperti pelanggan biasa (tanya jenis sewa, tunggu pesan beruntun, dsb). Ketik *tes off* untuk kembali ke mode admin.", $token, $url);
            logIt("ADMIN CMD: mode uji pelanggan AKTIF untuk $phone");
        } else {
            expClearPending($pdo, $phone, 'test_customer');
            sendWA($phone, "✅ Mode uji dimatikan. Kamu kembali sebagai admin.", $token, $url);
            logIt("ADMIN CMD: mode uji pelanggan NONAKTIF untuk $phone");
        }
        @http_response_code(200); exit('OK');
    }
    // Admin ketik PAUSE [nomor] untuk menonaktifkan bot untuk nomor tertentu selama 1 jam
    if (preg_match('/^pause\s+(628\d+|\+628\d+|08\d+)$/i', $cmd, $m)) {
        $targetPhone = preg_replace('/\D/', '', $m[1]);
        if (substr($targetPhone, 0, 1) === '0') $targetPhone = '62' . substr($targetPhone, 1);
        $nowStr = date('Y-m-d H:i:s');
        $pdo->prepare("INSERT INTO bot_paused_phones (phone, paused_by, status, created_at, updated_at) VALUES (?, 'admin', 'paused', ?, ?) ON DUPLICATE KEY UPDATE status='paused', created_at=VALUES(created_at), updated_at=VALUES(updated_at)")
            ->execute([$targetPhone, $nowStr, $nowStr]);
        $token = $cfg['wablas_token'] ?? '';
        $url   = rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/');
        sendWA($phone, "⏸️ Bot di-pause 1 jam untuk nomor *{$targetPhone}*.", $token, $url);
        logIt("ADMIN CMD: pause untuk $targetPhone oleh $phone");
        @http_response_code(200); exit('OK');
    }
}

// Mode uji: admin yang mengetik "tes on" diperlakukan sebagai pelanggan biasa untuk pesan-pesan berikutnya
if ($isAdmin && expGetPending($pdo, $phone, 'test_customer') !== null) {
    $isAdmin = false;
    logIt("MODE UJI PELANGGAN: $phone (nomor admin) diperlakukan sebagai pelanggan biasa");
}

// ── Cek bot_active — jika pause, skip semua pesan non-admin ────────────
if ($cfg['bot_active'] === false && !$isAdmin) {
    logIt("BOT PAUSED: pesan dari $phone diabaikan");
    @http_response_code(200); exit('OK');
}

// ── Cek pause per nomor (auto-resume setelah 1 jam) ────────────────────
$stmtPaused = $pdo->prepare("SELECT id, status, created_at FROM bot_paused_phones WHERE phone = ?");
$stmtPaused->execute([$phone]);
$pausedRow = $stmtPaused->fetch(PDO::FETCH_ASSOC);
if ($pausedRow && $pausedRow['status'] === 'paused') {
    $pausedAt  = new DateTime($pausedRow['created_at']);
    $now       = new DateTime();
    $diffMins  = ($now->getTimestamp() - $pausedAt->getTimestamp()) / 60;

    if ($diffMins < 60) {
        // Masih dalam 1 jam — abaikan semua pesan
        logIt("PHONE PAUSED: pesan dari $phone diabaikan ({$diffMins} menit)");
        @http_response_code(200); exit('OK');
    } else {
        // Sudah lewat 1 jam — update status ke play
        $nowStr = date('Y-m-d H:i:s');
        $pdo->prepare("UPDATE bot_paused_phones SET status = 'play', updated_at = ? WHERE phone = ?")
            ->execute([$nowStr, $phone]);
        logIt("PHONE PAUSE EXPIRED: $phone aktif kembali setelah {$diffMins} menit (status set to play)");
        logIt("PHONE RESUME: $phone aktif kembali");
    }
}

// ── Cek Blacklist dari bot_config.json ─────────────────────────────────
$blacklist = $cfg['blacklist_numbers'] ?? [];
if (!empty($blacklist)) {
    $phoneSuffix = substr($phone, -9);
    foreach ($blacklist as $bl) {
        $blClean = preg_replace('/\D/', '', $bl);
        if (substr($blClean, -9) === $phoneSuffix) {
            logIt("BLACKLIST: $phone diabaikan (cocok dengan $blClean)");
            @http_response_code(200);
            exit('OK');
        }
    }
}

// Bukti pembayaran dari penyewa (nomornya terdaftar di data rental / hutang) TETAP harus dibalas "kami cek dulu" — bukan diabaikan
$isPaymentProof = (!$isGroup && !$isFromMe && botLooksLikePaymentProof($type, $text, !empty($hasFile)));

// Nomor yang di-BYPASS admin (perintah "bypass 08xxx") tidak terkena filter kontak di bawah ini
$bypassNumber = (expGetPending($pdo, $phone, 'bypass') !== null);
if ($bypassNumber) { logIt("BYPASS: $phone dikecualikan dari filter Quick Send / rental / hutang"); }

// ── Cek nomor Quick Send (ci_qs_contacts) — nomor internal/kontak Quick Send, jangan dibalas bot ──
try {
    $phoneSuffix9 = $bypassNumber ? '#bypass#' : substr($phone, -9);
    $stmtQs = $pdo->query("SELECT no_hp FROM ci_qs_contacts WHERE is_active = 1");
    $qsHits = $stmtQs->fetchAll(PDO::FETCH_COLUMN);
    foreach ($qsHits as $qsRaw) {
        foreach (preg_split('/[,;\n]+/', (string)$qsRaw) as $qsOne) {
            $qsClean = preg_replace('/\D/', '', $qsOne);
            if ($qsClean !== '' && substr($qsClean, -9) === $phoneSuffix9) {
                logIt("QUICKSEND CONTACT: $phone diabaikan (cocok dengan $qsClean di ci_qs_contacts)");
                @http_response_code(200);
                exit('OK');
            }
        }
    }
} catch (\Throwable $e) {
    logIt("QUICKSEND CHECK ERROR: " . $e->getMessage());
}

// ── Cek nomor WhatsApp di tabel ci_rentals — nomor penyewa/kontak rental, jangan dibalas bot ──
try {
    $phoneSuffix9Rental = $bypassNumber ? '#bypass#' : substr($phone, -9);
    $stmtRentalWa = $pdo->query("SELECT whatsapp FROM ci_rentals WHERE whatsapp IS NOT NULL AND whatsapp != ''");
    $rentalWaHits = $stmtRentalWa->fetchAll(PDO::FETCH_COLUMN);
    foreach ($rentalWaHits as $rentalWaRaw) {
        foreach (preg_split('/[,;\n]+/', (string)$rentalWaRaw) as $rentalWaOne) {
            $rentalWaClean = preg_replace('/\D/', '', $rentalWaOne);
            if ($rentalWaClean !== '' && substr($rentalWaClean, -9) === $phoneSuffix9Rental) {
                if ($isPaymentProof) {
                    logIt("RENTAL CONTACT: $phone terdaftar di ci_rentals, pesan berupa gambar/berkas/bukti pembayaran -> tetap diproses (dibalas, bot dijeda, admin dikabari)");
                    break 2;
                }
                logIt("RENTAL CONTACT: $phone diabaikan (cocok dengan $rentalWaClean di ci_rentals)");
                @http_response_code(200);
                exit('OK');
            }
        }
    }
} catch (\Throwable $e) {
    logIt("RENTAL WA CHECK ERROR: " . $e->getMessage());
}

// ── Cek nomor debitur / orang yang memiliki hutang aktif di Rent Plan (ci_rental_debts) — jangan dibalas bot ──
try {
    $phoneSuffix9Debt = $bypassNumber ? '#bypass#' : substr($phone, -9);
    $stmtDebtWa = $pdo->query("
        SELECT r.whatsapp 
        FROM ci_rental_debts d 
        JOIN ci_rentals r ON r.rental_id = d.rental_id 
        WHERE d.status != 'lunas' 
          AND r.whatsapp IS NOT NULL AND r.whatsapp != ''
    ");
    $debtWaHits = $stmtDebtWa->fetchAll(PDO::FETCH_COLUMN);
    foreach ($debtWaHits as $debtWaRaw) {
        foreach (preg_split('/[,;\n]+/', (string)$debtWaRaw) as $debtWaOne) {
            $debtWaClean = preg_replace('/\D/', '', $debtWaOne);
            if ($debtWaClean !== '' && substr($debtWaClean, -9) === $phoneSuffix9Debt) {
                if ($isPaymentProof) {
                    logIt("DEBTOR CONTACT: $phone punya hutang aktif, pesan berupa gambar/berkas/bukti pembayaran -> tetap diproses (dibalas, bot dijeda, admin dikabari)");
                    break 2;
                }
                logIt("DEBTOR CONTACT: $phone diabaikan (memiliki hutang aktif di ci_rental_debts)");
                @http_response_code(200);
                exit('OK');
            }
        }
    }
} catch (\Throwable $e) {
    logIt("DEBT WA CHECK ERROR: " . $e->getMessage());
}

$token    = $cfg['wablas_token']     ?? '';
$url      = rtrim($cfg['wablas_url'] ?? 'https://sby.wablas.com', '/');
$prov     = $cfg['provider']         ?? 'groq';
$provCfg  = $cfg['providers'][$prov] ?? array();
$apiKey   = $provCfg['api_key']      ?? '';
$model    = $provCfg['model']        ?? '';
$endpoint = $provCfg['endpoint']     ?? '';

// Save history immediately to prevent concurrency/forgetting issues
if (!$isGroup && !empty($text) && !$isFromMe && $text !== '[GAMBAR_DIKIRIM]') {
    saveHistory($pdo, $phone, 'user', $text);
}

// ── DEBOUNCE PESAN BERUNTUN ─────────────────────────────────────────────────────────────────────
// Pelanggan sering mengetik beberapa baris dan menekan Enter di tiap baris -> tiap baris = 1 webhook terpisah. Dulu setiap baris
// dibalas sendiri-sendiri (balasan pertama belum tahu isi baris berikutnya, mis. "1 hari" terlewat lalu bot tanya lagi "berapa hari?").
// Sekarang: bot menunggu jeda hening (default 8 dtk; ubah lewat "debounce_seconds" di konfigurasi, 0 = mati), lalu membalas SEKALI
// untuk semua baris. Setiap baris tetap tersimpan di riwayat, jadi AI membaca semuanya.
$debounceSec = isset($cfg['debounce_seconds']) ? max(0, min(30, (int)$cfg['debounce_seconds'])) : 10;
$isPlainText = (($type === 'text' || $type === '') && !$isLocation && empty($hasFile) && $text !== '' && $text !== 'Pesan via katalog' && $text !== '[GAMBAR_DIKIRIM]');
$GLOBALS['BOT_DEBOUNCED'] = false;
$GLOBALS['BOT_BUF_ID'] = 0;
if (!($debounceSec > 0 && $isPlainText && !$isGroup && !$isFromMe && !$isAdmin)) {
    logIt("DEBOUNCE dilewati: window={$debounceSec}s type='$type' plain=" . ($isPlainText ? 'ya' : 'tidak') . " lokasi=" . ($isLocation ? 'ya' : 'tidak') . " admin=" . ($isAdmin ? 'ya' : 'tidak'));
}
if ($debounceSec > 0 && $isPlainText && !$isGroup && !$isFromMe && !$isAdmin) {
    try {
        botDebounceEnsureTable($pdo);
        $pdo->prepare("INSERT INTO ci_bot_msg_buffer (phone, msg_id, msg_text, created_at) VALUES (?, ?, ?, NOW())")
            ->execute(array($phone, (string)($msgId ?? ''), $text));
        $myBufId  = (int)$pdo->lastInsertId();
        // Dipakai untuk membatalkan balasan "usang": bila saat bot menyiapkan balasan ada pesan lebih baru dari pelanggan yang sama,
        // balasan lama dibuang dan balasan berikutnya yang mencakup semua pesan (riwayat) yang dikirim.
        $GLOBALS['BOT_BUF_ID']    = $myBufId;
        $GLOBALS['BOT_BUF_PHONE'] = $phone;
        $GLOBALS['BOT_PDO']       = $pdo;
        logIt("DEBOUNCE mulai: $phone buf=$myBufId jeda={$debounceSec}s");
        $waitUntil = microtime(true) + $debounceSec;
        $yield = false;
        do {
            usleep(700000);
            $chk = $pdo->prepare("SELECT
                (SELECT COUNT(*) FROM ci_bot_msg_buffer WHERE phone = ? AND claimed = 0 AND id > ?) AS newer,
                (SELECT TIMESTAMPDIFF(SECOND, MIN(created_at), NOW()) FROM ci_bot_msg_buffer WHERE phone = ? AND claimed = 0) AS oldest_age");
            $chk->execute(array($phone, $myBufId, $phone));
            $rw = $chk->fetch(PDO::FETCH_ASSOC);
            if ((int)($rw['newer'] ?? 0) > 0) {
                // Ada pesan yang lebih baru: serahkan padanya (kecuali sudah menunggu terlalu lama, >30 dtk -> proses sekarang)
                if ((int)($rw['oldest_age'] ?? 0) < 30) { $yield = true; }
                break;
            }
        } while (microtime(true) < $waitUntil);

        if ($yield) {
            logIt("DEBOUNCE: $phone masih mengetik - menunggu pesan berikutnya (buf=$myBufId)");
            @http_response_code(200); exit('OK');
        }

        // Klaim semua pesan yang belum diproses dari nomor ini dan gabungkan
        $claimToken = substr(md5(uniqid('', true)), 0, 24);
        $up = $pdo->prepare("UPDATE ci_bot_msg_buffer SET claimed = 1, claim_token = ? WHERE phone = ? AND claimed = 0");
        $up->execute(array($claimToken, $phone));
        if ($up->rowCount() === 0) {
            logIt("DEBOUNCE: pesan $phone sudah diproses proses lain - keluar");
            @http_response_code(200); exit('OK');
        }
        $sel = $pdo->prepare("SELECT msg_text FROM ci_bot_msg_buffer WHERE claim_token = ? ORDER BY id ASC");
        $sel->execute(array($claimToken));
        $partsMsg = array_values(array_filter(array_map('trim', $sel->fetchAll(PDO::FETCH_COLUMN)), 'strlen'));
        if (count($partsMsg) > 1) {
            $text = implode("\n", $partsMsg);
            $isAddressText = (!$isLocation) && looksLikeFullAddress($text);
            $GLOBALS['BOT_DEBOUNCED'] = true;
            logIt("DEBOUNCE: " . count($partsMsg) . " pesan digabung dari $phone, dibalas satu kali");
        }
    } catch (\Throwable $e) {
        logIt("DEBOUNCE ERROR (diabaikan, pesan diproses langsung): " . $e->getMessage());
    }
}



// Check if the incoming message contains an invoice number (starts with INV followed by alphanumeric characters)
$rentalByInvoice = null;
if (preg_match('/(INV[A-Z0-9]+)/i', $text, $matches)) {
    $invoice_number = strtoupper($matches[1]);
    try {
        $stmt = $pdo->prepare(
            "SELECT nama_pribadi, whatsapp, status, invoice_date, invoice_due_date, lama_sewa, invoice_number, status_pembayaran, payment_status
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

$stateNotes = array();   // catatan untuk AI (status percakapan)
$sewaType   = null;

// Pesan yang SAMA dari nomor yang sama dalam <25 detik dianggap kiriman ganda (mis. webhook terkirim dua kali) -> jangan dibalas dua kali
if (empty($GLOBALS['BOT_BUF_ID']) && $expUserId === false && !$isAdmin && empty($isFromMe) && trim((string)$text) !== '') {   // debounce sudah menangani pesan ganda
    $fp = md5(trim((string)$text));
    $lastMsg = expGetPending($pdo, $phone, 'last_msg');
    if (is_array($lastMsg) && ($lastMsg['h'] ?? '') === $fp && (time() - (int)($lastMsg['t'] ?? 0)) < 25) {
        logIt("DUPLICATE CONTENT: pesan yang sama dari $phone dalam <25 dtk - diabaikan");
        @http_response_code(200); exit('OK');
    }
    expSavePending($pdo, $phone, array('h' => $fp, 't' => time()), 'last_msg');
}

// ── PILIH SEWA PRIBADI / PERUSAHAAN FLOW ────────────────────────────────────
if ($expUserId === false && !$isAdmin && !$isPaymentProof) {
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

    // Jika sewa_type masih null (client baru / belum memilih)
    if ($sewaType === null) {
        $waitingSewaType = expGetPending($pdo, $phone, 'waiting_sewa_type');
        $ansType   = parseSewaTypeAnswer($text);
        $pureAnswer = isPureTypeAnswer($text);

        if ($ansType === 'perusahaan') {
            // Perusahaan -> simpan dan arahkan ke WA admin perusahaan
            expClearPending($pdo, $phone, 'waiting_sewa_type');
            expSavePending($pdo, $phone, 'perusahaan', 'sewa_type');
            $replyMsg = "Baik kak! Untuk penyewaan atas nama *Perusahaan/Kantor*, mohon hubungi admin khusus kami melalui WhatsApp di nomor berikut ya kak:\n\n👉 https://wa.me/62895384314416 (0895-3843-14416) 🙏😊";
            sendWA($phone, $replyMsg, $token, $url);
            saveHistory($pdo, $phone, 'assistant', $replyMsg);
            $nowStr = date('Y-m-d H:i:s');
            $pdo->prepare("INSERT INTO bot_paused_phones (phone, paused_by, status, created_at, updated_at) VALUES (?, 'customer', 'paused', ?, ?) ON DUPLICATE KEY UPDATE status='paused', created_at=VALUES(created_at), updated_at=VALUES(updated_at)")
                ->execute([$phone, $nowStr, $nowStr]);
            @http_response_code(200); exit('OK');
        } elseif ($ansType === 'pribadi') {
            expClearPending($pdo, $phone, 'waiting_sewa_type');
            expSavePending($pdo, $phone, 'pribadi', 'sewa_type');
            $sewaType = 'pribadi';
            if ($pureAnswer) {
                $replyMsg = "Siap kak, untuk pribadi ya 😊 Mau tanya spek laptop, harga sewa, atau langsung booking?";
                sendWA($phone, $replyMsg, $token, $url);
                saveHistory($pdo, $phone, 'assistant', $replyMsg);
                @http_response_code(200); exit('OK');
            }
            // Jawaban sekaligus berisi pertanyaan lain -> biarkan AI menjawab (jangan dicegat template)
            $stateNotes[] = "Pelanggan baru saja menyatakan sewa untuk PRIBADI. Jawab pertanyaannya langsung; jangan tanyakan jenis sewa lagi.";
        } else {
            if ($waitingSewaType === null) {
                if (isGreetingOnly($text)) {
                    // Hanya menyapa -> sapa balik + tanyakan jenis sewa
                    $replyMsg = "Halo kak! 😊 Selamat datang di Istana Komputer.\n\nSebelum kita lanjut, kakak berencana sewa laptop untuk kebutuhan *Pribadi* atau *Perusahaan/Kantor* nih? (Ketik pilihan kakak ya)";
                    sendWA($phone, $replyMsg, $token, $url);
                    saveHistory($pdo, $phone, 'assistant', $replyMsg);
                    expSavePending($pdo, $phone, '1', 'waiting_sewa_type');
                    @http_response_code(200); exit('OK');
                }
                // Pesan pertama sudah berisi pertanyaan/keperluan: JANGAN dicegat. AI menjawab lalu menanyakan jenis sewa di akhir.
                expSavePending($pdo, $phone, '1', 'waiting_sewa_type');
                $stateNotes[] = "Jenis sewa (pribadi / perusahaan) BELUM diketahui. Jawab dulu pertanyaan pelanggan secara langsung, lalu di akhir jawaban tanyakan singkat: sewa untuk pribadi atau kantor/perusahaan?";
            } else {
                $asks = max(1, (int)$waitingSewaType);
                if ($asks < 2) {
                    expSavePending($pdo, $phone, (string)($asks + 1), 'waiting_sewa_type');
                    $stateNotes[] = "Jenis sewa belum dijawab pelanggan (sudah ditanya sekali). Jawab dulu pertanyaannya, lalu ingatkan SEKALI lagi dengan kalimat yang berbeda dan singkat.";
                } else {
                    $stateNotes[] = "Jenis sewa belum dijawab tetapi sudah ditanya 2 kali: JANGAN tanya lagi. Jawab saja sesuai pertanyaan pelanggan.";
                }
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
                @http_response_code(200); exit('OK');
            }
            $replyMsg = "Kak, untuk penyewaan *Perusahaan/Kantor*, silakan langsung hubungi admin kami di WhatsApp berikut ya:\n\n👉 https://wa.me/62895384314416 (0895-3843-14416) 🙏😊";
            sendWA($phone, $replyMsg, $token, $url);
            saveHistory($pdo, $phone, 'assistant', $replyMsg);
            @http_response_code(200); exit('OK');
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
        @http_response_code(200); exit('OK');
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
        @http_response_code(200); exit('OK');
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
    @http_response_code(200); exit('OK');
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

// Setiap pelanggan mengirim gambar/dokumen (atau teks bukti pembayaran): bot menjawab singkat & profesional, bot DIJEDA untuk
// nomor itu, dan admin dikabari untuk memeriksa berkasnya. Isi berkas tidak dibaca oleh bot.
$isMediaFile = ($type === 'image' || $type === 'document' || !empty($hasFile));
$proofCond   = ($isMediaFile || $isPaymentProof || ($isTransferQuery && !$isAskingHowToTransfer));

if ($proofCond) {
    logIt("FILE/BUKTI HANDLER: berkas atau bukti pembayaran diterima dari $phone (type=$type, media=" . ($isMediaFile ? 'ya' : 'tidak') . ")");

    $nowStrPay = date('Y-m-d H:i:s');
    $pauseBy   = $isMediaFile ? 'file_received' : 'payment_proof';
    $pdo->prepare("INSERT INTO bot_paused_phones (phone, paused_by, status, created_at, updated_at) VALUES (?, ?, 'paused', ?, ?) ON DUPLICATE KEY UPDATE paused_by=VALUES(paused_by), status='paused', created_at=VALUES(created_at), updated_at=VALUES(updated_at)")
        ->execute([$phone, $pauseBy, $nowStrPay, $nowStrPay]);

    // Beberapa berkas dikirim beruntun -> cukup satu balasan & satu notifikasi (dalam 30 detik)
    $lastNotice = expGetPending($pdo, $phone, 'file_notice');
    if (is_array($lastNotice) && (time() - (int)($lastNotice['t'] ?? 0)) < 30) {
        logIt("FILE/BUKTI HANDLER: berkas beruntun dari $phone - balasan & notifikasi sudah dikirim, dilewati");
        @http_response_code(200); exit('OK');
    }
    expSavePending($pdo, $phone, array('t' => time()), 'file_notice');

    // Kata-kata balasan (bisa diganti lewat konfigurasi bot: "file_reply"; pisahkan beberapa pesan dengan |||)
    if ($isMediaFile) {
        $reply = !empty($cfg['file_reply']) ? (string)$cfg['file_reply']
            : "Terima kasih kak, file yang kakak kirim sudah kami terima 🙏|||Kami periksa terlebih dahulu ya kak, mohon ditunggu sebentar. Admin kami akan segera menindaklanjuti.";
    } else {
        $reply = "Terima kasih kak, informasi pembayarannya sudah kami terima 🙏|||Kami cek dulu ya kak untuk transaksinya, mohon ditunggu sebentar. Admin kami akan segera mengonfirmasi.";
    }
    sendWAHuman($phone, $reply, $token, $url);
    saveHistory($pdo, $phone, 'user', !empty($text) && $text !== '[GAMBAR_DIKIRIM]' ? $text : ($type === 'image' ? '[Mengirim gambar/foto]' : '[Mengirim file/dokumen]'));
    saveHistory($pdo, $phone, 'assistant', str_replace('|||', "\n", $reply));

    // ── Notifikasi ke semua nomor admin ──
    $jenisBukti = $type === 'image' ? 'gambar/foto' : ($type === 'document' ? 'dokumen' : ($isMediaFile ? 'file' : 'pesan teks'));
    $tfDetail = "";
    if (!$isMediaFile && $text !== '') $tfDetail .= "Isi pesan: " . mb_substr(preg_replace('/\s+/u', ' ', $text), 0, 300, 'UTF-8') . "\n";
    elseif ($isMediaFile && $text !== '' && $text !== '[GAMBAR_DIKIRIM]') $tfDetail .= "Keterangan dari pelanggan: " . mb_substr(preg_replace('/\s+/u', ' ', $text), 0, 300, 'UTF-8') . "\n";
    $mediaUrl = botMediaUrl($data);
    if ($mediaUrl !== '') $tfDetail .= "Berkas: " . $mediaUrl . "\n";
    if (!empty($customer['invoice_number'])) $tfDetail .= "Invoice terkait: {$customer['invoice_number']}" . (!empty($customer['status_pembayaran']) ? " (status bayar: {$customer['status_pembayaran']})" : "") . "\n";

    $adminNotif = "🔔 *Berkas / Bukti Masuk*\n\nDari: wa.me/{$phone}\nJenis: {$jenisBukti}\n" . $tfDetail . "\nBot untuk nomor ini sudah di-pause otomatis. Silakan periksa & tindak lanjuti manual di chat customer tsb, lalu ketik *play bot* di chat itu (dari nomor bisnis) kalau sudah selesai supaya bot aktif lagi.";
    foreach ($ADMIN_PHONES as $adminPhone) {
        sendWA($adminPhone, $adminNotif, $token, $url);
    }

    logIt("FILE/BUKTI HANDLER: replied to $phone, paused, notified admin");
    @http_response_code(200); exit('OK');
}

// ── Handle pesan suara / voice note / audio ────────────────────────────────
if ($type === 'audio' || $type === 'voice' || $type === 'ptt') {
    logIt("AUDIO HANDLER: pesan suara diterima dari $phone");

    $reply = "Maaf kak, voice notenya belum bisa kami dengar. Ketik aja ya 🙏";

    sendWA($phone, $reply, $token, $url);
    saveHistory($pdo, $phone, 'user', '[Mengirim pesan suara]');
    saveHistory($pdo, $phone, 'assistant', $reply);

    logIt("AUDIO HANDLER: replied to $phone");
    @http_response_code(200); exit('OK');
}

// ── Handle gambar DENGAN caption — masukkan caption sebagai pesan teks biasa ──
if ($type === 'image' && !empty($text) && $text !== '[GAMBAR_DIKIRIM]') {
    logIt("IMAGE WITH CAPTION: '$text' — treated as text message");
}

// -- Handle KONFIRMASI alamat teks yang baru di-geocode --
$pendingAddrConfirm = expGetPending($pdo, $phone, 'address_confirm');
$ynAddr = ($pendingAddrConfirm !== null && !$isLocation) ? parseYesNo($text) : null;
if ($pendingAddrConfirm !== null && !$isLocation && $ynAddr === null) {
    // Bukan jawaban Ya/Tidak (mis. pelanggan bertanya hal lain) -> jangan dijebak; AI yang menjawab
    $stateNotes[] = "Sistem baru saja menampilkan alamat hasil deteksi dan menunggu konfirmasi pelanggan (Ya/Tidak). Jawab dulu pertanyaan pelanggan, lalu ingatkan singkat untuk konfirmasi alamatnya.";
}
if ($pendingAddrConfirm !== null && !$isLocation && $ynAddr !== null) {
    $isYa    = ($ynAddr === 'ya');
    $isTidak = ($ynAddr === 'tidak');

    if ($isYa) {
        expClearPending($pdo, $phone, 'address_confirm');
        $jarak = (float) $pendingAddrConfirm['jarak'];
        $maps  = $pendingAddrConfirm['maps'] ?? '';
        if ($jarak > 40) {
            $jarakTeks = number_format($jarak, 1, '.', '') . ' km';
            $ongkirInfo = getOngkirByJarak($pdo, $jarak);
            $ongkirHint = "";
            if ($ongkirInfo && empty($ongkirInfo['out_of_range'])) {
                $ongkirHint = "\n\n\xf0\x9f\x92\xb0 *Estimasi Ongkir ({$jarakTeks}):* Antar saja Rp" . number_format($ongkirInfo['antar_saja'], 0, ',', '.') . " | Antar-Jemput Rp" . number_format($ongkirInfo['antar_jemput'], 0, ',', '.') . "\n";
            } else {
                $ongkirHint = "\n\nUntuk jarak tersebut, ongkir akan dihitung khusus oleh admin kami.\n";
            }
            // Sambungkan ke admin untuk konfirmasi ongkir luar jangkauan
            $nowStr = date('Y-m-d H:i:s');
            $pdo->prepare("INSERT INTO bot_paused_phones (phone, paused_by, status, created_at, updated_at) VALUES (?, 'customer', 'paused', ?, ?) ON DUPLICATE KEY UPDATE status='paused', created_at=VALUES(created_at), updated_at=VALUES(updated_at)")
                ->execute([$phone, $nowStr, $nowStr]);
            $replyMsg = "Lokasi kakak berada di jarak *{$jarakTeks}* dari toko kami.{$ongkirHint}\nKami tetap bisa melayani pengiriman ke lokasi kakak ya kak \xf0\x9f\x9a\x97 Opsi yang tersedia:\n1. \xf0\x9f\x9a\x97 *Antar ke lokasi kakak* (dengan ongkir)\n2. \xf0\x9f\x8f\xa0 *Ambil sendiri ke toko* (GRATIS ongkir)\n\nMohon tunggu sebentar ya kak, kami sambungkan ke admin untuk konfirmasi ongkir \xf0\x9f\x99\x8f";
            logIt("ADDR CONFIRM ya: jarak=$jarak km, melewati batas 40km - tawarkan ongkir + sambungkan admin");
        } elseif (in_array(expGetPending($pdo, $phone, 'sewa_type'), array('pribadi', 'perusahaan'), true)) {
            // Jenis sewa SUDAH diketahui -> jangan ditanya lagi, langsung putuskan sesuai radius
            $knownT = expGetPending($pdo, $phone, 'sewa_type');
            expClearPending($pdo, $phone, 'location_type');
            expSavePending($pdo, $phone, ['jarak' => $jarak, 'maps' => $maps, 'ts' => time()], 'last_location');
            $replyMsg = "Baik kak, alamatnya sudah kami catat 📍\n" . processLocationForType($pdo, $phone, $jarak, $knownT);
            logIt("ADDR CONFIRM ya: jarak=$jarak km - jenis sewa sudah diketahui ($knownT)");
        } else {
            expSavePending($pdo, $phone, ['jarak' => $jarak, 'maps' => $maps], 'location_type');
            expSavePending($pdo, $phone, ['jarak' => $jarak, 'maps' => $maps, 'ts' => time()], 'last_location');
            $jarakTeks = number_format($jarak, 1, '.', '') . ' km';
            $ongkirInfo = getOngkirByJarak($pdo, $jarak);
            $ongkirHint = "";
            if ($ongkirInfo && empty($ongkirInfo['out_of_range'])) {
                $ongkirHint = "\n\xf0\x9f\x92\xb0 *Estimasi Ongkir ({$jarakTeks}):* Antar saja Rp" . number_format($ongkirInfo['antar_saja'], 0, ',', '.') . " | Antar-Jemput Rp" . number_format($ongkirInfo['antar_jemput'], 0, ',', '.') . "\n";
            }
            $replyMsg = "Baik kak, jaraknya sekitar *{$jarakTeks}* dari toko kami{$ongkirHint}\nSebelum kami konfirmasi pengiriman, boleh tahu rencananya sewa untuk:\n1. \xf0\x9f\x8f\xa0 *Pribadi*\n2. \xf0\x9f\x8f\xa2 *Perusahaan / Kantor*";
            logIt("ADDR CONFIRM ya: jarak=$jarak km - lanjut tanya tipe sewa");
        }
    } elseif ($isTidak) {
        expClearPending($pdo, $phone, 'address_confirm');
        $replyMsg = "Baik kak, mohon maaf alamatnya kurang pas \xf0\x9f\x99\x8f Boleh coba share lokasi langsung lewat fitur *Share Location* WhatsApp ya kak? Biar kami bisa cek jaraknya lebih akurat \xf0\x9f\x93\x8d";
        logIt("ADDR CONFIRM tidak - minta share location");
    } else {
        $replyMsg = "Maaf kak, kami belum mengerti jawabannya \xf0\x9f\x98\x85 Apakah alamat yang terdeteksi tadi sudah *benar*? (Ya / Tidak)";
        logIt("ADDR CONFIRM: jawaban tidak dikenali, tanya ulang");
    }

    sendWA($phone, $replyMsg, $token, $url);
    saveHistory($pdo, $phone, 'assistant', $replyMsg);
    @http_response_code(200); exit('OK');
}

// -- Handle alamat TEKS baru -- geocode, lalu minta konfirmasi --
if ($isAddressText) {
    $geo = geocodeAddress($text);
    if ($geo) {
        $jarak = hitungJarakJalan(-6.2664338, 106.8758517, $geo['lat'], $geo['lng']);
        $jarakTeks = number_format($jarak, 1, '.', '') . ' km';
        $mapsUrl = "https://www.google.com/maps?q={$geo['lat']},{$geo['lng']}";

        expSavePending($pdo, $phone, ['jarak' => $jarak, 'maps' => $mapsUrl], 'address_confirm');

        $replyMsg = "Kami deteksi lokasi kakak di sekitar:\n\xf0\x9f\x93\x8d *{$geo['display_name']}*\n\nJaraknya kira-kira *{$jarakTeks}* dari toko kami. Ini sudah sesuai kak? (Ya / Tidak)\n\n_Kalau mau lebih akurat, kakak juga bisa share lokasi langsung lewat WhatsApp ya \xf0\x9f\x99\x8f_";
        logIt("ADDR TEXT geocoded: '$text' -> lat={$geo['lat']} lng={$geo['lng']} jarak=$jarak km");

        sendWA($phone, $replyMsg, $token, $url);
        saveHistory($pdo, $phone, 'assistant', $replyMsg);
        @http_response_code(200); exit('OK');
    } else {
        logIt("ADDR TEXT: geocoding gagal untuk '$text', lanjut ke AI normal");
    }
}

// ── Handle lokasi — tanya dulu pribadi/perusahaan, lalu putuskan radius ───────
$pendingLoc = expGetPending($pdo, $phone, 'location_type');

// Kasus A: ada pending lokasi tersimpan, dan user baru balas pribadi/perusahaan
$ansTypeLoc = ($pendingLoc !== null && isset($pendingLoc['jarak']) && !$isLocation) ? parseSewaTypeAnswer($text) : null;
if ($ansTypeLoc === 'pribadi' && !isPureTypeAnswer($text)) {
    // Jawaban pribadi + info/pertanyaan lain (mis. "pribadi 1 hari, ada deposit?"): catat pilihan lalu biarkan AI menjawab semuanya
    expClearPending($pdo, $phone, 'location_type');
    expSavePending($pdo, $phone, 'pribadi', 'sewa_type');
    $stateNotes[] = "Pelanggan memilih sewa PRIBADI dan lokasinya sudah diterima (jarak " . number_format((float)$pendingLoc['jarak'], 1, '.', '') . " km). Aturan: sewa pribadi hanya bisa diantar maksimal 20 km dari toko; di luar itu laptop diambil ke toko atau bisa beralih ke sewa perusahaan (maks 40 km). Sampaikan hasilnya sambil menjawab pertanyaan/info lain dari pelanggan.";
    $ansTypeLoc = null;
    $pendingLoc = null;
}
if ($pendingLoc !== null && isset($pendingLoc['jarak']) && !$isLocation && $ansTypeLoc === null) {
    // Bukan jawaban pribadi/perusahaan (mis. "Harus deposit ya kak") -> JANGAN dijebak; AI menjawab dulu
    $stateNotes[] = "Pelanggan sudah membagikan lokasi (jarak " . number_format((float)$pendingLoc['jarak'], 1, '.', '') . " km), tetapi jenis sewa (pribadi/perusahaan) belum dijawab. Jawab dulu pertanyaan pelanggan secara langsung, lalu tanyakan singkat sekali: sewa untuk pribadi atau kantor?";
}
if ($pendingLoc !== null && isset($pendingLoc['jarak']) && !$isLocation && $ansTypeLoc !== null) {
    $jarakTersimpan  = (float)$pendingLoc['jarak'];
    $jarakTeks       = number_format($jarakTersimpan, 1, '.', '') . ' km';
    $mapsUrl         = $pendingLoc['maps'] ?? '';

    $isPribadi     = ($ansTypeLoc === 'pribadi');
    $isPerusahaan  = ($ansTypeLoc === 'perusahaan');
    expSavePending($pdo, $phone, $ansTypeLoc, 'sewa_type');   // ingat pilihan agar tidak ditanya lagi

    if ($isPribadi) {
        expClearPending($pdo, $phone, 'location_type');
        $ongkirInfo = getOngkirByJarak($pdo, $jarakTersimpan);
        $ongkirMsg = "";
        if ($ongkirInfo && empty($ongkirInfo['out_of_range'])) {
            $ongkirMsg = "\n💰 *Estimasi Ongkir ({$jarakTeks}):*\n• Antar saja: Rp" . number_format($ongkirInfo['antar_saja'], 0, ',', '.') . "\n• Antar & jemput: Rp" . number_format($ongkirInfo['antar_jemput'], 0, ',', '.') . "\n";
        }
        if ($jarakTersimpan <= 20) {
            $replyMsg = "Siap kak! Lokasi kakak berjarak *{$jarakTeks}* dari toko kami, masuk dalam radius pengiriman untuk sewa pribadi (max 20km) 😊{$ongkirMsg}\nKami bisa antarkan laptopnya langsung ke lokasi kakak. Mau lanjut booking kak?";
        } elseif ($jarakTersimpan <= 40) {
            // 20-40km: bisa perusahaan, atau pilih opsi ongkir
            $replyMsg = "Lokasi kakak berjarak *{$jarakTeks}* dari toko kami ya kak.{$ongkirMsg}\nUntuk sewa *pribadi*, kami hanya bisa antar maks 20km \xf0\x9f\x99\x8f\n\nTapi ada 2 pilihan kak:\n1. \xf0\x9f\x8f\xa2 Sewa atas nama *Perusahaan/Kantor* — bisa kami antar sampai 40km\n2. \xf0\x9f\x8f\xa0 *Ambil sendiri ke toko* — GRATIS ongkir\n\nMau pilih yang mana kak?";
        } else {
            // >40km: tawarkan ongkir + sambungkan admin
            if (empty($ongkirMsg)) {
                $ongkirMsg = "\n\nUntuk jarak tersebut, ongkir akan dihitung khusus oleh admin kami.";
            }
            $nowStr = date('Y-m-d H:i:s');
            $pdo->prepare("INSERT INTO bot_paused_phones (phone, paused_by, status, created_at, updated_at) VALUES (?, 'customer', 'paused', ?, ?) ON DUPLICATE KEY UPDATE status='paused', created_at=VALUES(created_at), updated_at=VALUES(updated_at)")
                ->execute([$phone, $nowStr, $nowStr]);
            $replyMsg = "Lokasi kakak berjarak *{$jarakTeks}* dari toko kami.{$ongkirMsg}\n\nKami tetap bisa melayani pengiriman ke lokasi kakak \xf0\x9f\x9a\x97 Opsi yang tersedia:\n1. \xf0\x9f\x9a\x97 *Antar ke lokasi kakak* (dengan ongkir)\n2. \xf0\x9f\x8f\xa0 *Ambil sendiri ke toko* (GRATIS ongkir)\n\nMohon tunggu sebentar ya kak, kami sambungkan ke admin untuk konfirmasi ongkir \xf0\x9f\x99\x8f";
        }
        logIt("LOC HANDLER pribadi: jarak=$jarakTersimpan km");
    } elseif ($isPerusahaan) {
        expClearPending($pdo, $phone, 'location_type');
        if ($jarakTersimpan <= 40) {
            // Perusahaan dalam 40km — sambungkan ke admin untuk jasa kirim
            $nowStr = date('Y-m-d H:i:s');
            $pdo->prepare("INSERT INTO bot_paused_phones (phone, paused_by, status, created_at, updated_at) VALUES (?, 'customer', 'paused', ?, ?) ON DUPLICATE KEY UPDATE status='paused', created_at=VALUES(created_at), updated_at=VALUES(updated_at)")
                ->execute([$phone, $nowStr, $nowStr]);
            $replyMsg = "Oke kak! Lokasi kakak berjarak *{$jarakTeks}* dari toko — masih dalam jangkauan pengiriman untuk sewa perusahaan (max 40km) 😊\n\nUntuk jasa kirim sewa perusahaan, mohon tunggu ya kak, kami sambungkan ke admin kami 🙏";
            logIt("LOC HANDLER perusahaan OK: jarak=$jarakTersimpan km — paused for admin");
        } else {
            // >40km perusahaan: tawarkan ongkir khusus + sambungkan admin
            $ongkirInfo2 = getOngkirByJarak($pdo, $jarakTersimpan);
            $ongkirMsg2  = "";
            if ($ongkirInfo2 && empty($ongkirInfo2['out_of_range'])) {
                $ongkirMsg2 = "\n\n\xf0\x9f\x92\xb0 *Estimasi Ongkir ({$jarakTeks}):* Antar saja Rp" . number_format($ongkirInfo2['antar_saja'], 0, ',', '.') . " | Antar-Jemput Rp" . number_format($ongkirInfo2['antar_jemput'], 0, ',', '.') . "";
            } else {
                $ongkirMsg2 = "\n\nUntuk jarak tersebut, ongkir akan dihitung khusus oleh admin kami.";
            }
            $nowStr2 = date('Y-m-d H:i:s');
            $pdo->prepare("INSERT INTO bot_paused_phones (phone, paused_by, status, created_at, updated_at) VALUES (?, 'customer', 'paused', ?, ?) ON DUPLICATE KEY UPDATE status='paused', created_at=VALUES(created_at), updated_at=VALUES(updated_at)")
                ->execute([$phone, $nowStr2, $nowStr2]);
            $replyMsg = "Lokasi kakak berjarak *{$jarakTeks}* dari toko kami.{$ongkirMsg2}\n\nKami tetap bisa melayani pengiriman ke lokasi kakak \xf0\x9f\x9a\x97 Opsi yang tersedia:\n1. \xf0\x9f\x9a\x97 *Antar ke lokasi kakak* (dengan ongkir)\n2. \xf0\x9f\x8f\xa0 *Ambil sendiri ke toko* (GRATIS ongkir)\n\nMohon tunggu sebentar ya kak, kami sambungkan ke admin untuk konfirmasi \xf0\x9f\x99\x8f";
            logIt("LOC HANDLER perusahaan OUT: jarak=$jarakTersimpan km - tawarkan ongkir + sambungkan admin");
        }
    } else {
        // Jawaban tidak dikenali — tanya ulang
        $replyMsg = "Maaf kak, kami belum mengerti jawabannya 😅\n\nRencananya sewa untuk:\n1. 🏠 *Pribadi*\n2. 🏢 *Perusahaan / Kantor*";
        logIt("LOC HANDLER: jawaban tidak dikenali, tanya ulang");
    }

    sendWA($phone, $replyMsg, $token, $url);
    saveHistory($pdo, $phone, 'assistant', $replyMsg);
    @http_response_code(200); exit('OK');
}

// Kasus B: user baru kirim lokasi — tanya dulu pribadi/perusahaan
if ($isLocation) {
    $locRaw  = $GLOBALS['_locRaw'] ?? null;
    $jarak   = $locRaw ? hitungJarakJalan(-6.2664338, 106.8758517, (float)$locRaw['lat'], (float)$locRaw['lng']) : 0;
    $jarakTeks = number_format($jarak, 1, '.', '') . ' km';
    $mapsUrl = $locRaw ? "https://www.google.com/maps?q={$locRaw['lat']},{$locRaw['lng']}" : '';

    if ($jarak > 40) {
        // Jauh — jangan langsung tolak, tawari ongkir + sambungkan admin
        $ongkirInfoLoc = getOngkirByJarak($pdo, $jarak);
        $ongkirHintLoc = "";
        if ($ongkirInfoLoc && empty($ongkirInfoLoc['out_of_range'])) {
            $ongkirHintLoc = "\n\n\xf0\x9f\x92\xb0 *Estimasi Ongkir ({$jarakTeks}):* Antar saja Rp" . number_format($ongkirInfoLoc['antar_saja'], 0, ',', '.') . " | Antar-Jemput Rp" . number_format($ongkirInfoLoc['antar_jemput'], 0, ',', '.') . "";
        } else {
            $ongkirHintLoc = "\n\nUntuk jarak tersebut, ongkir akan dihitung khusus oleh admin kami.";
        }
        $nowStrLoc = date('Y-m-d H:i:s');
        $pdo->prepare("INSERT INTO bot_paused_phones (phone, paused_by, status, created_at, updated_at) VALUES (?, 'customer', 'paused', ?, ?) ON DUPLICATE KEY UPDATE status='paused', created_at=VALUES(created_at), updated_at=VALUES(updated_at)")
            ->execute([$phone, $nowStrLoc, $nowStrLoc]);
        $replyMsg = "Lokasi kakak berada di jarak *{$jarakTeks}* dari toko kami.{$ongkirHintLoc}\n\nKami tetap bisa melayani pengiriman ke lokasi kakak \xf0\x9f\x9a\x97 Opsi yang tersedia:\n1. \xf0\x9f\x9a\x97 *Antar ke lokasi kakak* (dengan ongkir)\n2. \xf0\x9f\x8f\xa0 *Ambil sendiri ke toko* (GRATIS ongkir)\n\nMohon tunggu sebentar ya kak, kami sambungkan ke admin untuk konfirmasi \xf0\x9f\x99\x8f";
        expClearPending($pdo, $phone, 'location_type');
        logIt("LOC: jarak=$jarak km, melewati batas 40km — tawarkan ongkir + sambungkan admin");
    } else {
        // Dalam jangkauan. Bila jenis sewa SUDAH diketahui -> langsung putuskan; bila belum -> tanya sekali
        expSavePending($pdo, $phone, ['jarak' => $jarak, 'maps' => $mapsUrl, 'ts' => time()], 'last_location');
        $knownTypeLoc = expGetPending($pdo, $phone, 'sewa_type');
        if (in_array($knownTypeLoc, array('pribadi', 'perusahaan'), true)) {
            expClearPending($pdo, $phone, 'location_type');
            $replyMsg = "Oke kak, lokasinya sudah kami terima 📍\n" . processLocationForType($pdo, $phone, $jarak, $knownTypeLoc);
            logIt("LOC: jarak=$jarak km - jenis sewa sudah diketahui ($knownTypeLoc), tidak tanya ulang");
            sendWA($phone, $replyMsg, $token, $url);
            saveHistory($pdo, $phone, 'assistant', $replyMsg);
            @http_response_code(200); exit('OK');
        }
        expSavePending($pdo, $phone, ['jarak' => $jarak, 'maps' => $mapsUrl], 'location_type');
        $ongkirInfo = getOngkirByJarak($pdo, $jarak);
        $ongkirHint = "";
        if ($ongkirInfo && empty($ongkirInfo['out_of_range'])) {
            $ongkirHint = "\n💰 *Estimasi Ongkir ({$jarakTeks}):* Antar saja Rp" . number_format($ongkirInfo['antar_saja'], 0, ',', '.') . " | Antar-Jemput Rp" . number_format($ongkirInfo['antar_jemput'], 0, ',', '.') . "\n";
        }
        $replyMsg = "Oke kak, lokasi kakak sudah kami terima 📍 (jarak sekitar *{$jarakTeks}* dari toko kami){$ongkirHint}\nSebelum kami konfirmasi pengiriman, boleh tahu rencananya sewa untuk:\n1. 🏠 *Pribadi*\n2. 🏢 *Perusahaan / Kantor*";
        logIt("LOC: jarak=$jarak km — asking type sewa");
    }

    sendWA($phone, $replyMsg, $token, $url);
    saveHistory($pdo, $phone, 'assistant', $replyMsg);
    @http_response_code(200); exit('OK');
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
        $msg = "Halo kak! mau tanya-tanya dulu atau langsung booking?";

        sendWA($phone, $msg, $token, $url);
        saveHistory($pdo, $phone, 'user', $text);
        saveHistory($pdo, $phone, 'assistant', $msg);

        logIt("CATALOG SELECTION RESPONDED");
        @http_response_code(200); exit('OK');
    }
}

// ── Handle customer minta admin / invoice ─────────────────────────────────
$adminTriggerWords = ['admin', 'hubungi admin', 'minta admin', 'cs', 'customer service', 'operator', 'mau ngomong admin', 'sambungkan admin'];
$isAdminRequest = false;
foreach ($adminTriggerWords as $kw) {
    if (stripos(trim($text), $kw) !== false && strlen(trim($text)) < 30) {
        $isAdminRequest = true; break;
    }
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

if ($isAdminRequest) {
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
    logIt("ADMIN REQUEST: $phone di-pause 1 jam");
    @http_response_code(200); exit('OK');
}

// ── Handle permintaan install aplikasi ─────────────────────────────────────
// Cek dulu apakah sedang menunggu jawaban nama app dari pesan sebelumnya
$pendingInstall = expGetPending($pdo, $phone, 'install_app');
if ($pendingInstall !== null && isset($pendingInstall['waiting'])) {
    $detectedApp     = detectAllowedApp($text, $ALLOWED_APPS);
    $disallowedApp   = detectDisallowedApp($text);

    if ($detectedApp) {
        $replyMsg = "Siap kak! *{$detectedApp['label']}* bisa kami install di laptop sewaan kakak 😊\n\nNanti saat laptop sudah tiba, konfirmasi ke kami dan kami akan bantu proses instalasinya ya kak 🙏";
        expClearPending($pdo, $phone, 'install_app');
        logIt("INSTALL pending: allowed app={$detectedApp['key']}");
    } elseif ($disallowedApp) {
        $replyMsg = "Maaf kak, untuk *{$disallowedApp}* belum bisa kami sediakan di laptop sewa ya 🙏\n\nAplikasi yang bisa kami install:\n• *Microsoft Office* (Word, Excel, PowerPoint)\n• *Browser* (Chrome, Firefox, Edge)\n• *Zoom Meeting*\n\nAda yang lain yang bisa dibantu kak?";
        expClearPending($pdo, $phone, 'install_app');
        logIt("INSTALL pending: disallowed app=$disallowedApp");
    } else {
        $replyMsg = "Maaf kak, kami belum kenal nama aplikasinya nih 😅\n\nAplikasi yang kami bisa install:\n• *Microsoft Office* (Word, Excel, PowerPoint)\n• *Browser* (Chrome, Firefox, Edge)\n• *Zoom Meeting*\n\nKakak butuh salah satu dari itu, atau ada kebutuhan lain kak?";
        logIt("INSTALL pending: app not recognized from reply");
    }
    sendWA($phone, $replyMsg, $token, $url);
    saveHistory($pdo, $phone, 'assistant', $replyMsg);
    @http_response_code(200); exit('OK');
}

// Deteksi permintaan install baru
if (isInstallQuery($text) && !$isLocation) {
    $detectedApp   = detectAllowedApp($text, $ALLOWED_APPS);
    $disallowedApp = detectDisallowedApp($text);

    if ($detectedApp) {
        // App langsung disebutkan dan diizinkan
        $replyMsg = "Siap kak! *{$detectedApp['label']}* bisa kami install di laptop sewaan kakak 😊\n\nNanti saat laptop sudah ada, konfirmasi ke kami ya dan kami bantu installasinya 🙏";
        expClearPending($pdo, $phone, 'install_app');
        logIt("INSTALL: allowed app={$detectedApp['key']}");
    } elseif ($disallowedApp) {
        // App disebutkan tapi tidak diizinkan
        $replyMsg = "Maaf kak, untuk *{$disallowedApp}* belum bisa kami sediakan di laptop sewa ya 🙏\n\nAplikasi yang bisa kami install:\n• *Microsoft Office* (Word, Excel, PowerPoint)\n• *Browser* (Chrome, Firefox, Edge)\n• *Zoom Meeting*\n\nAda yang lain yang bisa dibantu kak?";
        expClearPending($pdo, $phone, 'install_app');
        logIt("INSTALL: disallowed app=$disallowedApp");
    } else {
        // App belum disebutkan — tanya dulu
        $replyMsg = "Boleh kak, aplikasi apa yang ingin kakak install? 😊\n\nFYI, yang bisa kami install di laptop sewa:\n• *Microsoft Office* (Word, Excel, PowerPoint)\n• *Browser* (Chrome, Firefox, Edge)\n• *Zoom Meeting*\n\nKalau butuh selain itu, kami cek dulu ya kak 🙏";
        expSavePending($pdo, $phone, ['waiting' => true], 'install_app');
        logIt("INSTALL: asking for app name");
    }
    sendWA($phone, $replyMsg, $token, $url);
    saveHistory($pdo, $phone, 'assistant', $replyMsg);
    @http_response_code(200); exit('OK');
}

// ── Handle jika sewa selesai & minta diambil/dijemput ───────────────────────
$retrievalKeywords = ['ambil', 'jemput', 'kembalikan', 'kembali', 'selesai'];
$isRetrievalQuery = false;
$textLower = strtolower($text);

if (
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
) {
    if (strpos($textLower, 'ambil sendiri') === false && strpos($textLower, 'ambil langsung') === false) {
        $isRetrievalQuery = true;
    }
}

if ($isRetrievalQuery && !$isLocation) {
    $replyMsg = "Oke kak, kami info ke kurir dulu ya. Nanti mereka yang hubungi kakak langsung.";
    
    $nowStr = date('Y-m-d H:i:s');
    $pdo->prepare("INSERT INTO bot_paused_phones (phone, paused_by, status, created_at, updated_at) VALUES (?, 'customer', 'paused', ?, ?) ON DUPLICATE KEY UPDATE status='paused', created_at=VALUES(created_at), updated_at=VALUES(updated_at)")
        ->execute([$phone, $nowStr, $nowStr]);

    $displayPhone = $phone;
    if (substr($phone, 0, 2) === '62') {
        $displayPhone = '0' . substr($phone, 2);
    }
    $groupMsg = "Hi ada chat di wa bisnis yang perlu di balas dari nomor " . $displayPhone;
    $groupId = '120363407269753786';
    sendWA($groupId, $groupMsg, $token, $url);
    
    sendWA($phone, $replyMsg, $token, $url);
    saveHistory($pdo, $phone, 'assistant', $replyMsg);
    
    logIt("RETRIEVAL REQUEST: $phone di-pause 1 jam + notify group");
    @http_response_code(200); exit('OK');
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
        // Pelanggan sudah pernah sewa — tanyakan ke bos, sambungkan ke admin
        $nowStr = date('Y-m-d H:i:s');
        $pdo->prepare("INSERT INTO bot_paused_phones (phone, paused_by, status, created_at, updated_at) VALUES (?, 'customer', 'paused', ?, ?) ON DUPLICATE KEY UPDATE status='paused', created_at=VALUES(created_at), updated_at=VALUES(updated_at)")
            ->execute([$phone, $nowStr, $nowStr]);

        $nama = $customer['nama_pribadi'] ?? 'Kak';
        $msg  = "Sebentar ya kak *{$nama}*, kami tanyain dulu ke bos 🙏 nanti admin kami hubungi kakak ya.";
        logIt("PROMO: pelanggan lama ($nama) — pause + sambungkan admin");
    } else {
        // Orang baru / belum pernah sewa — arahkan ke halaman diskon
        $msg = "Info promo bisa cek di sini kak:\n🏷️ https://istanakomputer.com/HRIS/erp/diskon\n\nAda yang bisa dibantu lagi?";
        logIt("PROMO: pelanggan baru — arahkan ke halaman diskon");
    }

    sendWA($phone, $msg, $token, $url);
    saveHistory($pdo, $phone, 'assistant', $msg);
    @http_response_code(200); exit('OK');
}

// ── Handle pertanyaan cek data/status pesanan ────────────────────────────────
$dataCheckKeywords = ['data saya', 'data sudah masuk', 'sudah masuk', 'cek data', 'status pesanan', 'pesanan saya', 'data registrasi', 'sudah daftar', 'sudah terdaftar', 'apakah data', 'data apa sudah'];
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
        $bayar  = $customer['status_pembayaran'] === 'sudah' ? 'Lunas ✅' : 'Belum Bayar ⏳';
        $start  = $customer['invoice_date'] ?? '-';
        $end    = $customer['invoice_due_date'] ?? '-';

        $msg = "Data pesanan kak *{$nama}* dengan No. Invoice *{$inv}* berhasil ditemukan di sistem kami! 😊\n\n";
        $msg .= "📋 *No. Pesanan:* {$inv}\n";
        $msg .= "📅 *Periode:* {$start} s/d {$end}\n";
        $msg .= "💰 *Status Bayar:* {$bayar}\n";
        $msg .= "📦 *Status Rental:* {$status}\n\n";
        $msg .= "Admin kami akan segera memproses pesanan kakak dan menghubungi via WhatsApp ya kak 🙏";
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
    @http_response_code(200); exit('OK');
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

    // Jawaban harga yang ringkas & natural: link katalog + harga 1 hari/1 minggu/1 bulan, lalu tanya durasi
    // (jenis sewa hanya ditanyakan bila memang belum diketahui)
    $grpFilter = ($isI3 && !$isI5) ? 'i3' : (($isI5 && !$isI3) ? 'i5' : null);
    $prices    = $grpFilter ? getRentalPrices($pdo, $grpFilter) : getRentalPrices($pdo);
    $priceText = formatRentalPriceCompact($prices, $grpFilter);
    $askDur    = "Biasanya kakak butuh laptopnya untuk berapa hari? Nanti langsung saya hitungkan total biayanya 😊";
    $askType   = ($sewaType === null) ? " Oh iya, rencananya buat pribadi atau kantor kak?" : "";

    $msg  = "Ini katalog unitnya kak 👇\nhttps://wa.me/c/6281210846420";
    $msg .= "|||" . ($priceText !== "" ? $priceText . "\n" : "") . $askDur . $askType;

    sendWAHuman($phone, $msg, $token, $url);
    saveHistory($pdo, $phone, 'assistant', str_replace('|||', "\n\n", $msg));

    logIt("CATALOG SENT (Natural Language)");
    @http_response_code(200); exit('OK');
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

// ── STATUS PERCAKAPAN dari sistem: acuan agar AI TIDAK menanyakan ulang hal yang sudah dijawab ──
$stateLines = array();
$stType = ($sewaType === 'pribadi' || $sewaType === 'perusahaan') ? $sewaType : expGetPending($pdo, $phone, 'sewa_type');
if ($stType === 'pribadi' || $stType === 'perusahaan') {
    $stateLines[] = "- Jenis sewa: " . strtoupper($stType) . " (SUDAH dijawab pelanggan — JANGAN tanyakan lagi).";
}
$stLoc = expGetPending($pdo, $phone, 'last_location');
if (is_array($stLoc) && isset($stLoc['jarak'])) {
    $stOng = getOngkirByJarak($pdo, (float)$stLoc['jarak']);
    $stateLines[] = "- Lokasi pengiriman: SUDAH diterima sistem, jarak ±" . number_format((float)$stLoc['jarak'], 1, '.', '') . " km dari toko"
        . (($stOng && empty($stOng['out_of_range'])) ? " (estimasi ongkir antar Rp" . number_format($stOng['antar_saja'], 0, ',', '.') . " / antar-jemput Rp" . number_format($stOng['antar_jemput'], 0, ',', '.') . ")" : "")
        . ". Jangan minta lokasi lagi.";
}
foreach ($stateNotes as $sn) { $stateLines[] = "- " . $sn; }

// Pedoman gaya balas: hangat & natural seperti admin manusia yang mendengarkan
$system .= "\n\n" . implode("\n", [
    "GAYA BALAS WAJIB (natural seperti admin manusia yang ramah dan menyimak):",
    "- Kamu CS manusia Istana Komputer. Balas seperti orang yang sedang chat WhatsApp, bukan robot/template.",
    "- BACA seluruh riwayat chat dan STATUS PELANGGAN di bawah dengan teliti. JANGAN menanyakan lagi hal yang sudah dijawab atau sudah diketahui (jenis sewa, lokasi, unit, durasi, nama, dsb).",
    "- Jawab dulu pertanyaan pelanggan secara langsung, baru (jika perlu) ajukan SATU pertanyaan lanjutan yang relevan. Jangan bertanya lebih dari satu hal sekaligus.",
    "- Awali dengan tanggapan singkat yang menunjukkan kamu menyimak (mis. 'Oh iya kak', 'Siap kak', 'Betul kak', 'Boleh banget kak'); variasikan, jangan selalu pembuka yang sama.",
    "- Sapa dengan nama pelanggan bila diketahui (mis. 'Kak Ridwan'), tetapi jangan di setiap kalimat.",
    "- Nada hangat, sopan, santai. Emoji secukupnya (maksimal 1-2 per pesan). Hindari kalimat kaku seperti 'Terima kasih atas pertanyaannya' atau 'Dengan senang hati'.",
    "- Panjang menyesuaikan pertanyaan: pertanyaan sederhana cukup 1-2 kalimat; penjelasan boleh lebih panjang tetapi bagi menjadi paragraf pendek, atau pecah jadi 2-3 pesan pendek dengan pemisah '|||' (tulis '|||' di antara pesan).",
    "- Jangan mengulang persis kalimat/pertanyaan dari balasanmu sebelumnya. Jika pelanggan belum menjawab pertanyaanmu, tanyakan ulang dengan kata-kata berbeda dan singkat — setelah menjawab apa yang ia tanyakan.",
    "- Jawaban singkat pelanggan (mis. 'iya', 'boleh', 'ok', 'bagaimana kak') dipahami sesuai pertanyaan/penjelasan terakhirmu; lanjutkan ke langkah berikutnya, jangan menanyakan ulang atau berkata 'belum mengerti'.",
    "- Jangan kirim daftar harga/katalog panjang. Jika ditanya harga: sebut harga yang relevan dengan lama sewa yang dibutuhkan (bila durasi belum diketahui, tanyakan berapa hari lalu hitungkan total, termasuk deposit dan ongkir bila relevan).",
    "- Jika ada hal yang tidak bisa kamu putuskan atau perlu admin, katakan jujur dan tawarkan disambungkan ke admin. Jangan mengarang informasi.",
    "- LOKASI: Pelanggan bisa kasih lokasi dengan 2 cara — share lokasi WhatsApp, ATAU ketik alamat lengkap (nama jalan, nomor, RT/RW, kecamatan/kota). Sistem otomatis mendeteksi & memproses dua-duanya. JANGAN PERNAH MENEBAK jarak/ongkir sendiri kalau pelanggan cuma sebut nama daerah/patokan samar (misal: 'kebayoran lama dekat pasar', 'daerah jaksel'). Untuk itu, minta alamat lengkap atau share lokasi: 'Boleh kirim alamat lengkap atau share lokasinya lewat WA kak? Biar kami cek jarak dan ketersediaan pengirimannya secara akurat ya 🙏'.",
    "- LINK FORM PEMESANAN: https://istanakomputer.com/HRIS/rental-public — HANYA berikan link jika lokasi sudah dishare dan terkonfirmasi dalam jangkauan.",
    "- Link testimoni/ulasan: https://share.google/VQyiuELggZAzZ8kJD",
    "- Jangan pakai bullet point atau list kalau tidak perlu."
]);
if (!empty($stateLines)) {
    $system .= "\n\nSTATUS PELANGGAN SAAT INI (dicatat sistem — jadikan acuan):\n" . implode("\n", $stateLines);
}

// Instruksi penting: cara jawab pertanyaan data pelanggan
if ($customer && isset($customer['invoice_number'])) {
    $system .= "\n\nPENTING: Pelanggan ini SUDAH terdaftar dan memiliki sewa/rental aktif. JANGAN PERNAH menyuruh pelanggan ini mengisi form pendaftaran sewa lagi (https://istanakomputer.com/HRIS/rental-public) atau memposisikan/memperlakukannya sebagai pelanggan baru untuk urusan apa pun (seperti tukar dokumen jaminan, perpanjangan sewa, tanya status, dll). Layani langsung permintaan mereka karena data mereka sudah tercatat di sistem.";
} else {
    $system .= "\n\nPENTING: Pelanggan ini BELUM terdaftar. Jika ditanya 'apakah data sudah masuk' — jawab belum ada dan minta isi form di https://istanakomputer.com/HRIS/rental-public. JANGAN suruh login Google.";
}

// Jika pelanggan lama ingin memperpanjang, berikan instruksi kuat di system prompt
if ($isPerpanjang) {
    $system .= "\n\nPENTING: Pelanggan ini ingin MEMPERPANJANG / EXTEND sewa laptop. Karena dia adalah pelanggan aktif, DEPOSIT Rp700.000 TIDAK PERLU dibayarkan lagi (deposit lama masih ditahan/berlaku). Cukup hitung biaya sewa saja berdasarkan durasi tambahan (harga/hari × jumlah hari perpanjangan) tanpa deposit. JANGAN sebutkan deposit Rp700.000 dalam perhitungan biaya perpanjangan ini.";
}

// Aturan pembayaran sewa vs deposit
$system .= "\n\nPENTING: Pembayaran sewa TIDAK BOLEH menggunakan uang yang dipakai untuk deposit. Uang sewa dan uang deposit adalah hal yang berbeda dan terpisah. Uang deposit adalah jaminan yang baru bisa dikembalikan setelah laptop kembali dalam kondisi baik.";

// Aturan sewa perusahaan
$system .= "\n\nPENTING: Sewa atas nama PERUSAHAAN / KANTOR / INSTANSI wajib melakukan pembayaran/transfer sebesar 100% di awal sebelum unit laptop dikirim.";

// Aturan komisi/referral sewa perusahaan
$system .= "\n\nPENTING: Jika ada pelanggan dari PERUSAHAAN yang meminta komisi (referral/perantara), jelaskan/informasikan bahwa jika mereka merekomendasikan/menginfokan ke perusahaan mereka untuk sewa di tempat kita, maka akan mendapatkan DISKON sebesar 8% dari total transaksi.";

// Aturan ganti jaminan sewa
$system .= "\n\nPENTING: Jika ada pelanggan yang ingin mengganti jaminan/dokumen jaminan yang sudah diserahkan, informasikan bahwa penggantian BISA dilakukan, tetapi harus ditukar dengan dokumen jaminan lain yang sah dari daftar resmi kami di: https://istanakomputer.com/HRIS/erp/guarantees";

// Aturan Biaya Administrasi Sewa Dinamis [ID #5096]
$botAdminFee = isset($cfg['rental_admin_fee']) ? (int)$cfg['rental_admin_fee'] : get_rental_admin_fee();
$botDepKtp   = isset($cfg['rental_deposit_ktp']) ? (int)$cfg['rental_deposit_ktp'] : get_rental_deposit_ktp();
$botDepStd   = isset($cfg['rental_deposit_standar']) ? (int)$cfg['rental_deposit_standar'] : get_rental_deposit_standar();

$system .= "\n\nATURAN BIAYA ADMINISTRASI SEWA:";
$system .= "\n- Biaya administrasi sewa laptop adalah Rp " . number_format($botAdminFee, 0, ',', '.') . " per pesanan (hanya dikenakan 1 kali di awal).";
if ($botAdminFee === 0) {
    $system .= " Saat ini sedang ada promo gratis/bebas biaya administrasi sewa.";
}

// Aturan Ketentuan Deposit & Jaminan Dokumen (SANGAT PENTING)
$system .= "\n\nATURAN KETENTUAN DEPOSIT & JAMINAN DOKUMEN (SANGAT PENTING):";
$system .= "\nAda 3 pilihan/skema jaminan sewa laptop:";
$system .= "\n1. OPSI STANDAR (Deposit Rp" . number_format($botDepStd, 0, ',', '.') . "): Deposit uang Rp" . number_format($botDepStd, 0, ',', '.') . " (uang jaminan refundable/dikembalikan saat laptop kembali dalam kondisi baik) + menyerahkan 2 jenis dokumen fisik jaminan asli (DOKUMEN ASLI WAJIB DITAHAN SELAMA MASA SEWA).";
$system .= "\n2. OPSI TANPA DEPOSIT (Jika Keberatan Deposit): Jika pelanggan KEBERATAN dengan deposit atau bertanya apakah bisa sewa tanpa deposit uang, tegaskan bahwa BISA TANPA DEPOSIT, yaitu dengan menyerahkan jaminan 4 JENIS DOKUMEN FISIK ASLI (DOKUMEN ASLI WAJIB DITAHAN SELAMA MASA SEWA).";
$system .= "\n3. OPSI TANPA DOKUMEN JAMINAN: Jika pelanggan tidak bisa atau tidak mau menyerahkan dokumen jaminan, BISA TANPA DOKUMEN JAMINAN, yaitu dengan menyerahkan uang jaminan/deposit sebesar Rp" . number_format($botDepKtp, 0, ',', '.') . " (refundable/dikembalikan saat sewa selesai).";
$system .= "\n- ATURAN MUTLAK WAJIB BILANG JAMINAN DITAHAN: Setiap kali bot menjelaskan syarat jaminan atau menyebutkan dokumen jaminan kepada pelanggan, bot WAJIB MENJELASKAN DAN MENYATAKAN SECARA JELAS KEPADA PELANGGAN BAHWA DOKUMEN FISIK JAMINAN ASLI TERSEBUT WAJIB DITAHAN OLEH PIHAK RENTAL SELAMA MASA SEWA BERLANGSUNG, dan baru akan dikembalikan utuh setelah unit laptop dikembalikan dalam kondisi baik. JANGAN SAMPAI LUPA menyatakan bahwa jaminan wajib ditahan!";
$system .= "\n- Dokumen jaminan yang sah antara lain: KTP, STNK Motor/Mobil, BPKB Motor/Mobil, Ijazah (SMA/K/D3/S1/S2/S3), Akte Lahir, atau KTP Direktur.";
$system .= "\n- NPWP TIDAK BISA dan TIDAK BOLEH digunakan sebagai dokumen jaminan sewa (karena tidak ada pilihan NPWP di form pendaftaran sewa https://istanakomputer.com/HRIS/rental-public).";
$system .= "\n- JANGAN PERNAH menyarankan, mengizinkan, menyetujui, atau menyebutkan bahwa NPWP dapat dipakai sebagai dokumen jaminan sewa.";
$system .= "\n- Jika pelanggan menanyakan atau menyebut NPWP sebagai jaminan (misal: 'KTP sama NPWP' atau 'bisa pakai NPWP?'), tegaskan secara ramah bahwa NPWP TIDAK BISA digunakan untuk jaminan sewa, dan arahkan ke pilihan dokumen sah lainnya.";
$system .= "\n- PANDUAN MENJAWAB: Saat pertama kali menjelaskan harga/syarat umum, tawarkan opsi standar dulu (deposit Rp700.000 + 2 dokumen asli yang wajib ditahan). Hanya tawarkan opsi tanpa deposit (4 dokumen asli wajib ditahan) atau tanpa dokumen jaminan (uang Rp2,5 jt) jika pelanggan merasa keberatan dengan deposit, bertanya apakah bisa tanpa deposit, atau bertanya apakah bisa tanpa dokumen jaminan.";

// =========================================================================
// ATURAN AKTIF SURUH REVIEW / MINTA ULASAN PELANGGAN (SANGAT PENTING)
// =========================================================================
$autoAskReview = $cfg['auto_ask_review'] ?? true;
$reviewUrl = !empty($cfg['review_url']) ? $cfg['review_url'] : 'https://share.google/VQyiuELggZAzZ8kJD';

if ($autoAskReview) {
    $system .= "\n\nATURAN AKTIF SURUH REVIEW / MINTA ULASAN (SANGAT PENTING):";
    $system .= "\n- Bot WAJIB aktif mengajak dan menyuruh pelanggan untuk memberikan review / ulasan bintang 5!";
    $system .= "\n- Kapan bot harus menyuruh review? Ketika pelanggan:";
    $system .= "\n  1. Mengucapkan terima kasih ('makasih', 'terima kasih', 'makasi ya', 'thanks', 'makasih banyak', dll.)";
    $system .= "\n  2. Menyatakan sewa / transaksi selesai, laptop sudah sampai / diterima / dikembalikan ('laptopnya bagus', 'lancar kak', 'unit sudah sampai', 'laptop sudah diterima', 'sudah dikembalikan', 'sewa selesai', 'oke mantap')";
    $system .= "\n  3. Menyampaikan rasa puas atau konfirmasi bahwa urusan sewa telah tuntas";
    $system .= "\n- Cara menjawab:";
    $system .= "\n  a. Balas ucapan pelanggan dengan ramah & santai ('Sama-sama kak! Senang bisa bantu 🙏' / 'Siap, sama-sama kak! 🙏')";
    $system .= "\n  b. LANGSUNG ajak dan minta tolong pelanggan untuk memberikan review bintang 5 dengan menyertakan link: {$reviewUrl}";
    $system .= "\n  c. Contoh format balasan bot: 'Sama-sama kak! Senang bisa bantu 🙏 Boleh minta tolong luangkan waktu sebentar untuk kasih ulasan bintang 5 di link ini kak? {$reviewUrl} Sangat berarti buat kami, makasih banyak ya kak! 😊'";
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
$system .= "\n- Batas radius pengiriman toko kami: sewa pribadi maksimal 20 km, sewa perusahaan/kantor maksimal 40 km.";

// Instruksi keras: JANGAN sebut nomor telepon admin dalam balasan
$system .= "\n\nATURAN KERAS: JANGAN PERNAH menyebut nomor telepon, nomor WhatsApp, atau nomor kontak apapun dalam balasan kamu. Jangan pernah mengarahkan pelanggan untuk 'hubungi admin di [nomor]'. Jika ada yang perlu ditangani admin, katakan saja 'mohon tunggu, kami sambungkan ke admin ya kak 🙏' tanpa menyebut nomor.";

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
if (!$hasUserMsg && empty($GLOBALS['BOT_DEBOUNCED'])) {   // pesan gabungan sudah ada di riwayat sebagai baris-baris terpisah
    $history[] = array('role' => 'user', 'content' => $text);
}
logIt("History dikirim ke AI: ".count($history)." pesan");

if (botSuperseded()) {
    logIt("DEBOUNCE: sebelum memanggil AI ditemukan pesan lebih baru dari $phone - balasan ini dilewati");
    @http_response_code(200); exit('OK');
}
$reply = callAI($endpoint, $apiKey, $model, $system, $history);

// ── Filter paksa: ganti semua link/nama foxgeen ──────────────────────────────
if ($reply) {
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
    // Bersihkan spasi berlebih akibat penghapusan
    $reply = preg_replace('/[ \t]{2,}/', ' ', trim($reply));   // hanya spasi berlebih; jangan meratakan baris/paragraf
    $reply = preg_replace('/\n{3,}/', "\n\n", $reply);
    logIt("FILTER: nomor telepon dan hubungi-admin sudah difilter dari reply AI");
}

logIt("Reply: ".substr($reply, 0, 100));

if ($reply) {
    sendWAHuman($phone, $reply, $token, $url);   // bila ada '|||' / sangat panjang: dipecah jadi beberapa pesan pendek
    saveHistory($pdo, $phone, 'assistant', str_replace('|||', "\n\n", $reply));
} else {
    // ── AI gagal total (semua retry gagal) — JANGAN biarkan customer diem-in ──
    logIt("AI GAGAL TOTAL untuk $phone setelah semua retry — kirim fallback message");
    $fallbackMsg = "Mohon maaf kak, sistem kami lagi ada kendala teknis sebentar 🙏 Boleh coba kirim ulang pesannya dalam beberapa saat lagi ya? Kalau masih belum dibalas, admin kami akan segera bantu.";
    sendWA($phone, $fallbackMsg, $token, $url);
    saveHistory($pdo, $phone, 'assistant', $fallbackMsg);

    // Notifikasi admin kalau AI gagal, biar ketauan kalau providernya lagi bermasalah
    $adminFailNotif = "⚠️ *AI GAGAL MERESPON*\n\nCustomer: wa.me/{$phone}\nProvider aktif: {$prov}\nPenyebab: " . ($GLOBALS['AI_LAST_ERROR'] ?? 'tidak diketahui') . "\n\nCustomer sudah dikirim pesan fallback otomatis. Cek log bot/wa_debug.log untuk detail errornya (biasanya rate limit / timeout API).";
    foreach ($ADMIN_PHONES as $adminPhoneFail) {
        sendWA($adminPhoneFail, $adminFailNotif, $token, $url);
    }
}

logIt("DONE (" . round(microtime(true) - ($GLOBALS['BOT_T0'] ?? microtime(true)), 1) . " dtk)");
@http_response_code(200);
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
$ADMIN_PHONES = array('6281210846420');
$EXPENSE_PHONES = array();

// ======= REDEFINED DB CONNECTION =======

function connectDB() {
    $db = \Config\Database::connect();
    $host = $db->hostname;
    $username = $db->username;
    $password = $db->password;
    $database = $db->database;
    return new PDO(
        "mysql:host={$host};dbname={$database};charset=utf8mb4",
        $username, $password,
        array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION)
    );
}

// ======= HELPER FUNCTIONS FOR BOT =======
function botLoadConfig() {
    if (!file_exists(CONFIG_FILE)) return array('bot_active' => true);
    $cfg = json_decode(file_get_contents(CONFIG_FILE), true);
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

function normalizePhone($p) {
    $p = preg_replace('/\D/', '', $p);
    if (substr($p, 0, 1) === '0') $p = '62'.substr($p, 1);
    return $p;
}

function sendWA($phone, $msg, $token, $url, $buttons = null, $link = null) {
    // Ada pesan lebih baru dari pelanggan yang sama? Balasan ini sudah usang -> jangan dikirim (dan jangan memicu jeda/pause);
    // balasan berikutnya akan mencakup semua pesan pelanggan.
    if (!empty($GLOBALS['BOT_BUF_PHONE']) && $phone === $GLOBALS['BOT_BUF_PHONE'] && botSuperseded()) {
        logIt("DEBOUNCE: balasan ke $phone DIBATALKAN (ada pesan lebih baru dari pelanggan; balasan berikutnya mencakup semuanya)");
        $GLOBALS['BOT_SUPERSEDED_SEND'] = true;
        return 0;
    }
    $groupId = '120363407269753786';
    if ($phone !== $groupId) {
        $isRedirection = (stripos($msg, 'sambungkan ke admin') !== false) || 
                         (stripos($msg, 'mohon tunggu') !== false && stripos($msg, 'admin') !== false) ||
                         (stripos($msg, 'menghubungi') !== false && stripos($msg, 'admin') !== false);
                         
        if ($isRedirection) {
            $nowStr = date('Y-m-d H:i:s');
            try {
                $pdo = connectDB();
                $pdo->prepare("INSERT INTO bot_paused_phones (phone, paused_by, status, created_at, updated_at) VALUES (?, 'customer', 'paused', ?, ?) ON DUPLICATE KEY UPDATE status='paused', created_at=VALUES(created_at), updated_at=VALUES(updated_at)")
                    ->execute([$phone, $nowStr, $nowStr]);
                logIt("REDIRECT PAUSE AUTO: Bot paused for $phone");
            } catch (Exception $e) {
                logIt("REDIRECT PAUSE AUTO ERROR: " . $e->getMessage());
            }

            $displayPhone = $phone;
            if (substr($phone, 0, 2) === '62') {
                $displayPhone = '0' . substr($phone, 2);
            }
            $groupMsg = "Hi ada chat di wa bisnis yang perlu di balas dari nomor " . $displayPhone;
            logIt("GROUP NOTIFICATION: Sending notify to group $groupId for phone $phone");
            sendWA($groupId, $groupMsg, $token, $url);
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

    $maxRetries = 3;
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
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_SSL_VERIFYHOST => 0
        ));
        $raw = curl_exec($ch);
        $http = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        logIt("SEND Attempt $attempt to $phone endpoint=$endpoint HTTP=$http response=".substr($raw, 0, 200));

        $sentOk = ($http === 200);
        $jr     = json_decode((string) $raw, true);
        if ($sentOk && is_array($jr) && array_key_exists('status', $jr) && $jr['status'] === false) {
            // Wablas membalas HTTP 200 tetapi menolak pesan (mis. device WhatsApp terputus / kuota habis)
            $sentOk = false;
            logIt("!! WABLAS MENOLAK PESAN ke $phone: " . substr((string) ($jr['message'] ?? $raw), 0, 200));
        } elseif ($http === 0) {
            logIt("!! WABLAS TIDAK TERJANGKAU (timeout / koneksi gagal) saat kirim ke $phone");
        } elseif ($http >= 400) {
            logIt("!! WABLAS ERROR HTTP $http saat kirim ke $phone: " . substr((string) $raw, 0, 200));
        }
        if ($sentOk) {
            $GLOBALS['BOT_REPLIED'] = true;
            $http = 200;
            break;
        }
        if ($http === 200) {
            $http = 502; // tampak sukses di HTTP tetapi ditolak Wablas
        }

        if ($attempt < $maxRetries) {
            usleep(1000000); // Wait 1 second before retrying
        }
    }

    if ($http !== 200) {
        logIt("!! SEND GAGAL PERMANEN ke $phone setelah $maxRetries percobaan (HTTP=$http) — cek status device / kuota Wablas");
    }
    return $http;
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
        $took = round(curl_getinfo($ch, CURLINFO_TOTAL_TIME), 1);
        curl_close($ch);

        logIt("AI Attempt $attempt: HTTP=$http waktu={$took}s cerr=$err raw=".substr($raw, 0, 300));

        // Simpan penyebab terakhir (dipakai pada notifikasi admin saat AI gagal total)
        if ($http === 0)                          { $GLOBALS['AI_LAST_ERROR'] = 'tidak ada respon / timeout' . ($err ? " ($err)" : ''); }
        elseif ($http === 429)                    { $GLOBALS['AI_LAST_ERROR'] = 'HTTP 429 - rate limit / kuota AI penuh'; }
        elseif ($http === 401 || $http === 403)   { $GLOBALS['AI_LAST_ERROR'] = "HTTP $http - API key AI ditolak / kadaluarsa"; }
        elseif ($http >= 500)                     { $GLOBALS['AI_LAST_ERROR'] = "HTTP $http - server provider AI sedang bermasalah"; }
        elseif ($http !== 200)                    { $GLOBALS['AI_LAST_ERROR'] = "HTTP $http - " . substr(trim(strip_tags((string) $raw)), 0, 120); }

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

// Kirim respons 200 ke Wablas lebih awal lalu lanjutkan proses di latar belakang.
// Hanya aktif bila server mendukung fastcgi_finish_request / litespeed_finish_request; bila tidak, perilaku lama dipakai.
function botAckWebhook() {
    static $done = false;
    if ($done) { return; }
    $done = true;
    if (headers_sent()) { return; }
    $finish = null;
    if (function_exists('fastcgi_finish_request'))       { $finish = 'fastcgi_finish_request'; }
    elseif (function_exists('litespeed_finish_request')) { $finish = 'litespeed_finish_request'; }
    if ($finish === null) { logIt("ACK DINI dilewati: server tidak mendukung finish_request"); return; }

    ignore_user_abort(true);
    header('Content-Type: text/plain; charset=utf-8');
    header('Content-Length: 2');
    header('Connection: close');
    echo 'OK';
    while (ob_get_level() > 0) { @ob_end_flush(); }
    @flush();
    $finish();
    logIt("ACK DINI terkirim ke Wablas (" . round(microtime(true) - ($GLOBALS['BOT_T0'] ?? microtime(true)), 2) . " dtk sejak webhook masuk)");
}

// Diagnosa: filter mana yang membuat bot DIAM untuk suatu nomor (dipakai oleh ?debug=SECRET&phone=...)
function botWhyIgnored($pdo, $phone, $cfg, $adminPhones) {
    $suffix  = substr($phone, -9);
    $isAdmin = in_array($phone, $adminPhones);
    $out     = array();
    $first   = null;
    $hint    = '';
    $row = function ($ok, $label, $detail = '', $h = '') use (&$out, &$first, &$hint) {
        $tag = ($ok === true) ? '[ OK  ] ' : (($ok === false) ? '[BLOK ] ' : '[INFO ] ');
        $out[] = $tag . $label . ($detail !== '' ? ' — ' . $detail : '');
        if ($ok === false && $first === null) { $first = $label . ($detail !== '' ? ' — ' . $detail : ''); $hint = $h; }
    };

    $out[] = "DIAGNOSA BOT — nomor $phone (9 digit terakhir: $suffix)" . ($isAdmin ? ' [NOMOR ADMIN]' : '');
    $out[] = str_repeat('=', 64);

    // 1. Konfigurasi dasar
    $prov = $cfg['provider'] ?? 'groq';
    $pc   = $cfg['providers'][$prov] ?? array();
    $row(!empty($cfg['wablas_token']), 'Token Wablas terisi');
    $row(!empty($pc['api_key']) && !empty($pc['endpoint']) && !empty($pc['model']), "AI provider '$prov' (api_key / endpoint / model terisi)");

    // 2. Bot aktif global
    $botOff = ($cfg['bot_active'] === false && !$isAdmin);
    $row(!$botOff, 'Bot aktif (global)', $botOff ? 'bot dimatikan' : 'aktif', 'Nyalakan bot di menu Bot WA, atau admin ketik: play bot');

    // 3. Trial mode
    if (!empty($cfg['trial_mode'])) {
        $inTrial = in_array($phone, $cfg['trial_numbers'] ?? array());
        $row($inTrial, 'Mode trial', $inTrial ? 'nomor ada di whitelist' : 'nomor TIDAK ada di whitelist trial', 'Matikan mode trial atau tambahkan nomor ke whitelist');
    } else {
        $row(true, 'Mode trial', 'nonaktif');
    }

    // 4. Pause per nomor
    try {
        $st = $pdo->prepare("SELECT status, paused_by, created_at FROM bot_paused_phones WHERE phone = ?");
        $st->execute(array($phone));
        $p = $st->fetch(PDO::FETCH_ASSOC);
        if ($p && $p['status'] === 'paused') {
            $mins = (time() - strtotime($p['created_at'])) / 60;
            if ($mins < 60) {
                $row(false, 'Dijeda per nomor', 'dijeda oleh ' . $p['paused_by'] . ' sejak ' . $p['created_at'] . ' (' . round($mins) . ' menit lalu; otomatis lanjut setelah 60 menit)', "Admin ketik dari WA admin: play $phone");
            } else {
                $row(true, 'Dijeda per nomor', 'pernah dijeda tetapi sudah lewat 60 menit');
            }
        } else {
            $row(true, 'Dijeda per nomor', 'tidak dijeda');
        }
    } catch (\Throwable $e) { $row(null, 'Dijeda per nomor', 'gagal cek: ' . $e->getMessage()); }

    // 5. Blacklist
    $blHit = '';
    foreach (($cfg['blacklist_numbers'] ?? array()) as $bl) {
        if (substr(preg_replace('/\D/', '', $bl), -9) === $suffix) { $blHit = $bl; }
    }
    $row($blHit === '', 'Blacklist', $blHit === '' ? 'tidak ada di blacklist' : "cocok dengan $blHit", 'Hapus nomor dari blacklist di pengaturan Bot WA');

    // 6-8. Filter kontak (dilewati bila BYPASS)
    $bypass = (expGetPending($pdo, $phone, 'bypass') !== null);
    if ($bypass) {
        $row(null, 'BYPASS admin', 'AKTIF — filter Quick Send / rental / hutang dilewati untuk nomor ini');
    }
    $howBypass = "Untuk mencoba bot dengan nomor ini, admin ketik dari WA admin: bypass $phone";

    try {
        $hits = array();
        foreach ($pdo->query("SELECT no_hp FROM ci_qs_contacts WHERE is_active = 1")->fetchAll(PDO::FETCH_COLUMN) as $raw) {
            foreach (preg_split('/[,;\n]+/', (string)$raw) as $one) {
                $c = preg_replace('/\D/', '', $one);
                if ($c !== '' && substr($c, -9) === $suffix) { $hits[] = $c; }
            }
        }
        $row($bypass || !$hits, 'Kontak Quick Send (ci_qs_contacts)', $hits ? 'nomor terdaftar (' . implode(', ', array_unique($hits)) . ')' : 'tidak terdaftar', $howBypass . ' atau nonaktifkan kontaknya di Quick Send');
    } catch (\Throwable $e) { $row(null, 'Kontak Quick Send', 'gagal cek: ' . $e->getMessage()); }

    try {
        $hits = array();
        foreach ($pdo->query("SELECT rental_id, invoice_number, whatsapp, status, created_at FROM ci_rentals WHERE whatsapp IS NOT NULL AND whatsapp != ''")->fetchAll(PDO::FETCH_ASSOC) as $r) {
            foreach (preg_split('/[,;\n]+/', (string)$r['whatsapp']) as $one) {
                $c = preg_replace('/\D/', '', $one);
                if ($c !== '' && substr($c, -9) === $suffix) { $hits[] = '#' . $r['rental_id'] . ' ' . $r['invoice_number'] . ' (' . $r['status'] . ', ' . substr($r['created_at'], 0, 10) . ')'; }
            }
        }
        $row($bypass || !$hits, 'Nomor ada di data rental (ci_rentals)', $hits ? 'ADA di ' . count($hits) . ' rental: ' . implode('; ', array_slice($hits, 0, 4)) : 'tidak ada', $howBypass . ' (atau hapus/ubah nomor WhatsApp pada rental uji)');
    } catch (\Throwable $e) { $row(null, 'Nomor di data rental', 'gagal cek: ' . $e->getMessage()); }

    try {
        $hits = array();
        foreach ($pdo->query("SELECT r.whatsapp FROM ci_rental_debts d JOIN ci_rentals r ON r.rental_id = d.rental_id WHERE d.status != 'lunas' AND r.whatsapp IS NOT NULL AND r.whatsapp != ''")->fetchAll(PDO::FETCH_COLUMN) as $raw) {
            foreach (preg_split('/[,;\n]+/', (string)$raw) as $one) {
                $c = preg_replace('/\D/', '', $one);
                if ($c !== '' && substr($c, -9) === $suffix) { $hits[] = $c; }
            }
        }
        $row($bypass || !$hits, 'Punya hutang aktif (ci_rental_debts)', $hits ? 'ADA hutang aktif' : 'tidak ada', $howBypass . ' atau lunasi hutangnya');
    } catch (\Throwable $e) { $row(null, 'Hutang aktif', 'gagal cek: ' . $e->getMessage()); }

    // 9. Status percakapan
    foreach (array('sewa_type', 'waiting_sewa_type', 'location_type', 'address_confirm') as $k) {
        $v = expGetPending($pdo, $phone, $k);
        $row(null, "Status percakapan '$k'", $v === null ? '-' : (is_array($v) ? json_encode($v) : (string)$v));
    }

    $out[] = str_repeat('-', 64);
    if ($first !== null) {
        $out[] = "KESIMPULAN: pesan dari nomor ini DIABAIKAN bot.";
        $out[] = "Penyebab : $first";
        if ($hint !== '') { $out[] = "Solusi   : $hint"; }
    } else {
        $out[] = "KESIMPULAN: tidak ada filter yang memblokir nomor ini.";
        $out[] = "Jika tetap tidak dibalas, cek baris log di bawah: cari AI Attempt (HTTP 429/5xx/0), SEND Attempt / WABLAS, atau SCRIPT BERHENTI.";
    }

    // Log terkait nomor ini
    $out[] = '';
    $out[] = "LOG TERAKHIR yang menyebut nomor ini (maks 60 baris):";
    $lines = file_exists(LOG_FILE) ? file(LOG_FILE) : array();
    $mine  = array();
    foreach ($lines as $ln) { if (strpos($ln, $suffix) !== false) { $mine[] = rtrim($ln); } }
    $out[] = $mine ? implode("\n", array_slice($mine, -60)) : '(tidak ada baris log untuk nomor ini — webhook dari Wablas mungkin tidak pernah masuk)';

    $errs = array();
    foreach ($lines as $ln) { if (strpos($ln, '!!') !== false) { $errs[] = rtrim($ln); } }
    $out[] = '';
    $out[] = "GANGGUAN TERAKHIR di seluruh log (baris bertanda !!, maks 15):";
    $out[] = $errs ? implode("\n", array_slice($errs, -15)) : '(tidak ada)';

    return implode("\n", $out) . "\n";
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
        if (!$redisConf) {
            return null;
        }
        $redis = new Predis\Client([
            'scheme' => 'tcp',
            'host'   => $redisConf['host'] ?? '127.0.0.1',
            'port'   => $redisConf['port'] ?? 6379,
            'password' => $redisConf['password'] ?? null,
            'timeout' => 2.0,
        ]);
        $redis->ping();
        return $redis;
    } catch (Exception $e) {
        logIt("REDIS CONNECTION ERROR: " . $e->getMessage());
        $redis = false; // Mark connection as failed so we don't retry on every call
        return null;
    }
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
                    $out[] = array('role' => $decoded['role'], 'content' => $decoded['content']);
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
        $out[] = array('role' => $r['role'], 'content' => $r['content']);
    }
    logIt("MYSQL HISTORY loaded (fallback): ".count($out)." messages untuk $phone");
    return $out;
}

function saveHistory($pdo, $phone, $role, $content) {
    if ($role === 'assistant' && !empty($GLOBALS['BOT_SUPERSEDED_SEND'])) { return; }   // balasan dibatalkan -> jangan dicatat sebagai terkirim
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

    $pdo->prepare(
        "INSERT INTO bot_wa_history (phone, role, content) VALUES (?, ?, ?)"
    )->execute(array($phone, $role, $content));

    $pdo->prepare(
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
}

function getCustomer($pdo, $phone) {
    $suffix = substr(preg_replace('/\D/', '', $phone), -9);

    // Cari di ci_rentals dulu
    $stmt = $pdo->prepare(
        "SELECT nama_pribadi, whatsapp, status, invoice_date, invoice_due_date, lama_sewa, invoice_number, status_pembayaran, payment_status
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
    if (!$c) {
        $nm = trim(mb_substr(preg_replace('/[^\p{L}\p{N} .\'-]/u', '', (string)$name), 0, 40, 'UTF-8'));
        return "Pelanggan baru (belum ada data sewa)." . ($nm !== '' ? " Nama profil WhatsApp: {$nm} (boleh dipanggil 'Kak {$nm}')." : "");
    }
    if (($c['_source'] ?? '') === 'ci_rentals') {
        $nama    = $c['nama_pribadi']      ?? '-';
        $order   = $c['invoice_number']    ?? '-';
        $status  = $c['status']            ?? '-';
        $bayar   = $c['status_pembayaran'] ?? '-';
        $start   = $c['invoice_date']      ?? '-';
        $end     = $c['invoice_due_date']  ?? '-';
        $dur     = $c['lama_sewa']         ?? '-';
        return "Pelanggan: {$nama}, no order: {$order}, status sewa: {$status}, status bayar: {$bayar}, sewa: {$start} s/d {$end} ({$dur} hari). Pelanggan ini SUDAH memiliki pesanan aktif, jangan tanyakan booking lagi.";
    }
    return "Pelanggan: {$c['nama_penanggung_jawab']}, laptop: {$c['kode_laptop']}, status: {$c['status_pembayaran']}.";
}

function isLaptopQuery($text) {
    $keywords = array(
        'katalog', 'daftar laptop', 'laptop apa', 'ada laptop', 'stok laptop',
        'spek', 'spesifikasi', 'ram', 'processor', 'hardisk', 'ssd',
        'tipe laptop', 'jenis laptop', 'laptop yang', 'laptop tersedia',
        'mau sewa', 'mau rental', 'info laptop', 'harga laptop', 'harga sewa',
        'biaya', 'tarif', 'bayar berapa', 'pricelist', 'daftar harga',
        'laptop murah', 'laptop gaming', 'laptop kerja', 'rekomendasi laptop'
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

$ALLOWED_APPS = [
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
            "SELECT kode_laptop, nama_laptop, ram, hardisk, procesor, kondisi, catatan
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

// Bot melayani calon penyewa umum => harga 'semua' + 'pribadi' (pribadi menggantikan 'semua' pada group & periode sama);
// harga khusus 'perusahaan' tidak ditampilkan.
function filterHargaBot($rows) {
    $key = function ($r) { return strtolower(trim((string)($r['nama_group'] ?? ''))) . '|' . (int)($r['nama_harga'] ?? 0) . '|' . (string)($r['nama_harga2'] ?? ''); };
    $specific = array();
    foreach ($rows as $r) {
        if (strtolower(trim((string)($r['jenis_harga'] ?? 'semua'))) === 'pribadi') { $specific[$key($r)] = true; }
    }
    $out = array();
    foreach ($rows as $r) {
        if (strtolower(trim((string)($r['satuan'] ?? 'hari'))) === 'bulan') { continue; } // tarif bulanan bukan per hari
        $j = strtolower(trim((string)($r['jenis_harga'] ?? 'semua')));
        if ($j === 'perusahaan') { continue; }
        if ($j !== 'pribadi' && isset($specific[$key($r)])) { continue; }
        $out[] = $r;
    }
    return $out;
}

function getRentalPrices($pdo, $group = null) {
    try {
        if ($group) {
            // SELECT * agar kolom jenis_harga ikut terbaca bila sudah ada (aman jika belum ada)
            $stmt = $pdo->prepare("SELECT *, nama_harga as min_qty, nama_harga2 as max_qty, harga as price_per_unit 
                                   FROM mas_harga 
                                   WHERE LOWER(nama_group) = LOWER(?) 
                                   ORDER BY CAST(nama_harga AS UNSIGNED) ASC");
            $stmt->execute([$group]);
            return filterHargaBot($stmt->fetchAll(PDO::FETCH_ASSOC));
        } else {
            return filterHargaBot($pdo->query("SELECT *, nama_harga as min_qty, nama_harga2 as max_qty, harga as price_per_unit 
                                FROM mas_harga 
                                ORDER BY nama_group ASC, CAST(nama_harga AS UNSIGNED) ASC")->fetchAll(PDO::FETCH_ASSOC));
        }
    } catch (Exception $e) {
        logIt("ERROR getRentalPrices: ".$e->getMessage());
        return array();
    }
}

// Deteksi berkas (gambar/dokumen/video) pada payload webhook Wablas. Dibuat longgar karena format kiriman bisa berbeda-beda:
// tipe pesan (image/imageMessage/document/...), field media di payload, atau isi pesan berupa nama berkas / URL berkas.
// Kembali: array('is' => bool, 'kind' => image|document|video, 'via' => keterangan untuk log)
function botDetectMedia($data, $type, $text = '') {
    $type = strtolower((string)$type);
    $kindFromType = function ($t) {
        if ($t === '' || $t === 'text' || $t === 'chat') return null;
        if (strpos($t, 'image') !== false || in_array($t, array('photo', 'picture', 'img'), true)) return 'image';
        if (strpos($t, 'document') !== false || in_array($t, array('file', 'pdf', 'doc'), true)) return 'document';
        if (strpos($t, 'video') !== false || $t === 'gif') return 'video';
        return null;
    };
    $k = $kindFromType($type);
    if ($k) return array('is' => true, 'kind' => $k, 'via' => "messageType=$type");

    $kindFromNameOrMime = function ($v) {
        $v = strtolower((string)$v);
        if (preg_match('~(pdf|word|sheet|excel|zip|rar|officedocument|msword|\.docx?|\.xlsx?|\.pptx?)~', $v)) return 'document';
        if (preg_match('~(video|\.mp4|\.mov)~', $v)) return 'video';
        return 'image';
    };
    $fileUrlRe = '~^https?://\S+\.(jpe?g|png|webp|gif|pdf|docx?|xlsx?|pptx?|zip|rar|mp4|mov)(\?\S*)?$~i';
    $fileNameRe = '~^[\w\-. ()]+\.(jpe?g|png|webp|gif|pdf|docx?|xlsx?|pptx?|zip|rar|mp4|mov)$~i';
    $mimeKey = '';
    foreach (array('mimetype', 'mime_type', 'mimeType') as $mk) { if (!empty($data[$mk]) && is_string($data[$mk])) { $mimeKey = $data[$mk]; break; } }

    // 1. field media di tingkat atas payload
    foreach (array('file', 'media', 'image', 'images', 'document', 'attachment', 'attachments', 'filename', 'file_name',
                   'fileurl', 'file_url', 'mediaurl', 'media_url', 'imageurl', 'image_url', 'mimetype', 'mime_type') as $key) {
        if (isset($data[$key]) && (is_array($data[$key]) ? !empty($data[$key]) : (is_scalar($data[$key]) && trim((string)$data[$key]) !== ''))) {
            $val = is_array($data[$key]) ? json_encode($data[$key]) : (string)$data[$key];
            return array('is' => true, 'kind' => $kindFromNameOrMime($mimeKey . ' ' . $val . ' ' . $key), 'via' => "field:$key");
        }
    }
    foreach (array('url', 'link') as $key) {   // 'url'/'link' juga dipakai pesan biasa -> harus berupa URL berkas
        if (!empty($data[$key]) && is_string($data[$key]) && preg_match($fileUrlRe, trim($data[$key]))) {
            return array('is' => true, 'kind' => $kindFromNameOrMime($data[$key]), 'via' => "field:$key(url berkas)");
        }
    }
    // 2. payload bersarang (message/data berupa objek: imageMessage, documentMessage, dst.)
    foreach (array('message', 'data') as $root) {
        if (!empty($data[$root]) && is_array($data[$root])) {
            $stack = array(array($data[$root], 0));
            while ($stack) {
                list($node, $d) = array_pop($stack);
                foreach ($node as $nk => $nv) {
                    $lk = strtolower((string)$nk);
                    if (preg_match('/^(imagemessage|documentmessage|videomessage|image|document|video|mimetype|mime_type|filename|file_name)$/', $lk) && !empty($nv)) {
                        $kd = (strpos($lk, 'document') !== false) ? 'document' : ((strpos($lk, 'video') !== false) ? 'video' : $kindFromNameOrMime($lk . ' ' . (is_string($nv) ? $nv : '')));
                        return array('is' => true, 'kind' => $kd, 'via' => "nested:$root.$lk");
                    }
                    if (is_array($nv) && $d < 3) $stack[] = array($nv, $d + 1);
                }
            }
        }
    }
    // 3. isi pesan hanya berupa URL berkas / nama berkas
    $t = trim((string)$text);
    if ($t !== '' && (preg_match($fileUrlRe, $t) || preg_match($fileNameRe, $t))) {
        return array('is' => true, 'kind' => $kindFromNameOrMime($t), 'via' => 'teks berupa nama/URL berkas');
    }
    return array('is' => false, 'kind' => '', 'via' => '');
}

// URL berkas (gambar/dokumen) dari webhook Wablas, untuk dicantumkan pada notifikasi admin
function botMediaUrl($data) {
    foreach (array('url', 'file', 'image', 'media', 'link', 'document', 'fileUrl', 'file_url', 'mediaUrl', 'media_url') as $k) {
        if (!empty($data[$k]) && is_string($data[$k]) && preg_match('~^https?://~i', $data[$k])) return $data[$k];
    }
    return '';
}

// ── Deteksi BUKTI PEMBAYARAN (gambar/dokumen ATAU teks notifikasi bank) ────────────────────────────
// Bot tidak bisa membaca isi gambar, jadi cukup dikenali sebagai bukti transfer -> "kami cek dulu ya kak" + notifikasi ke admin.
function botLooksLikePaymentProof($type, $text, $hasFile = false) {
    $type = strtolower((string)$type);
    if ($hasFile || in_array($type, array('image', 'document', 'imagemessage', 'documentmessage', 'photo', 'picture', 'file', 'pdf'), true)) return true;
    $t = mb_strtolower((string)$text, 'UTF-8');
    if ($t === '' || $t === '[gambar_dikirim]') return $t === '[gambar_dikirim]';
    // Bertanya cara/tujuan transfer = BUKAN bukti
    if (preg_match('/(ke ?mana|rekening|no\.? ?rek|cara (transfer|bayar)|bisa transfer|via apa|transfer ke mana)/u', $t)) return false;
    if (preg_match('/\b(m-?transfer|transfer\s+berhasil|berhasil\s+transfer|bukti\s*(transfer|tf|bayar|pembayaran|dp)|struk\s*(transfer|bayar)|resi\s*(transfer|bayar)|nota\s*bayar|tanda\s*terima)\b/u', $t)) return true;
    if (preg_match('/\b(sudah|udah|udh|telah|barusan|baru)\s*(saya\s*|aku\s*|kami\s*)?(transfer|tf|bayar|dibayar|ditransfer|kirim\s*(uang|dp))\b/u', $t)) return true;
    if (preg_match('/\b(dp|deposit|pembayaran|transfernya|tf\s*nya)\b.{0,40}\b(sudah|udah|masuk|cek)\b/u', $t)) return true;
    // Isi notifikasi bank: nominal + kata kunci transaksi
    if (preg_match('/rp\.?\s*[\d.,]{4,}/iu', $t) && preg_match('/\b(berhasil|sukses|ref\.?|referensi|no\.? ?ref|transaksi|tujuan|penerima)\b/u', $t)) return true;
    return false;
}
// Ambil nominal / no. ref / penerima dari teks notifikasi bank (bila ada)
function botExtractTransferInfo($text) {
    $info = array();
    if (preg_match('/rp\.?\s*([\d.,]{4,})/iu', $text, $m)) {
        $num = preg_replace('/[.,]\d{2}$/', '', trim($m[1]));      // buang desimal ",00"/".00"
        $num = (int)preg_replace('/\D/', '', $num);
        if ($num > 0) $info['nominal'] = 'Rp' . number_format($num, 0, ',', '.');
    }
    if (preg_match('/\bref\.?\s*[:.]?\s*([A-Za-z0-9]{6,})/iu', $text, $m)) $info['ref'] = $m[1];
    if (preg_match('/\bke\s+(\d{6,})\b/iu', $text, $m)) $info['rekening'] = $m[1];
    return $info;
}

// ── Pemahaman pesan pelanggan (per KATA UTUH, bukan potongan kata) ─────────────
// Dulu memakai strpos: "harga" cocok dengan "ga " (dianggap TIDAK), "sewa" cocok dengan "ya" (dianggap YA),
// dan angka "1"/"2" di mana pun dianggap pilihan menu -> bot salah paham dan mengulang pertanyaan.
function botWords($text) {
    $t = mb_strtolower(trim((string)$text), 'UTF-8');
    $t = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $t);
    return trim(preg_replace('/\s+/u', ' ', $t));
}
function botWordCount($text) {
    $w = botWords($text);
    return $w === '' ? 0 : count(explode(' ', $w));
}
// 'pribadi' | 'perusahaan' | null (bukan jawaban atas pertanyaan jenis sewa)
function parseSewaTypeAnswer($text) {
    $t = botWords($text);
    if ($t === '') return null;
    if ($t === '1') return 'pribadi';
    if ($t === '2') return 'perusahaan';
    $pribadi    = preg_match('/\b(pribadi|personal|perorangan|sendiri|individu)\b/u', $t);
    $perusahaan = preg_match('/\b(perusahaan|kantor|company|instansi|bisnis|korporat|pt|cv)\b/u', $t);
    if ($pribadi && $perusahaan) return null;
    if (botWordCount($t) > 8) return null;
    if ($pribadi)    return 'pribadi';
    if ($perusahaan) return 'perusahaan';
    return null;
}
// 'ya' | 'tidak' | null — hanya bila jelas (kata pertama, atau pesan sangat singkat)
function parseYesNo($text) {
    $t = botWords($text);
    if ($t === '') return null;
    $yes = array('ya','iya','iyaa','yaa','yup','yoi','betul','benar','bener','sesuai','oke','ok','okay','siap','sip','boleh','lanjut','setuju');
    $no  = array('tidak','bukan','salah','nggak','ngga','gak','enggak','engga','belum','jangan');
    $w = explode(' ', $t);
    if (in_array($w[0], $yes, true)) return 'ya';
    if (in_array($w[0], $no, true))  return 'tidak';
    if (count($w) <= 2) {
        foreach ($w as $x) {
            if (in_array($x, $yes, true)) return 'ya';
            if (in_array($x, $no, true))  return 'tidak';
        }
    }
    return null;
}
function isGreetingOnly($text) {
    $t = botWords($text);
    if ($t === '') return true;
    return (bool)preg_match('/^(h+a+l+o+|h+a+i+|h+i+|p+|permisi|assalamualaikum|assalamu alaikum|salam|selamat (pagi|siang|sore|malam)|test|tes|hello)( (kak|kakak|min|admin|gan|sis|bang|bos|pak|bu|ibu|bapak|mba|mas))*$/u', $t);
}

// True bila pesan HANYA berisi jawaban jenis sewa (mis. "pribadi", "buat pribadi aja kak"), tanpa informasi/pertanyaan lain
// (mis. "pribadi 1 hari" atau "pribadi, ada deposit?" -> bukan murni; AI yang harus membacanya).
function isPureTypeAnswer($text) {
    $filler = array('pribadi','personal','perorangan','sendiri','individu','perusahaan','kantor','company','instansi','bisnis','korporat','pt','cv',
                    'untuk','buat','sewa','kak','kakak','aja','saja','ya','iya','dong','nih','sih','deh','1','2','nya');
    $t = botWords($text);
    if ($t === '') return false;
    foreach (explode(' ', $t) as $w) { if (!in_array($w, $filler, true)) return false; }
    return true;
}

// True bila setelah pesan ini ada pesan LEBIH BARU dari pelanggan yang sama (di penampung debounce)
function botSuperseded() {
    static $yes = false;
    if ($yes) return true;
    $id = (int)($GLOBALS['BOT_BUF_ID'] ?? 0);
    $ph = $GLOBALS['BOT_BUF_PHONE'] ?? '';
    $pdo = $GLOBALS['BOT_PDO'] ?? null;
    if ($id <= 0 || $ph === '' || !$pdo) return false;
    try {
        $st = $pdo->prepare("SELECT COUNT(*) FROM ci_bot_msg_buffer WHERE phone = ? AND id > ?");
        $st->execute(array($ph, $id));
        if ((int)$st->fetchColumn() > 0) { $yes = true; return true; }
    } catch (\Throwable $e) {}
    return false;
}

// Tabel penampung pesan beruntun (debounce): satu baris per pesan yang masuk
function botDebounceEnsureTable($pdo) {
    static $done = false;
    if ($done) return;
    $done = true;
    // Aturan penamaan: tabel baru berawalan "ci_". Tabel lama (bot_msg_buffer) yang sempat dibuat otomatis diganti namanya.
    try {
        $hasOld = $pdo->query("SHOW TABLES LIKE 'bot_msg_buffer'")->fetch();
        $hasNew = $pdo->query("SHOW TABLES LIKE 'ci_bot_msg_buffer'")->fetch();
        if ($hasOld && !$hasNew) { $pdo->exec("RENAME TABLE bot_msg_buffer TO ci_bot_msg_buffer"); }
    } catch (\Throwable $e) {}
    $pdo->exec("CREATE TABLE IF NOT EXISTS ci_bot_msg_buffer (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        phone VARCHAR(30) NOT NULL,
        msg_id VARCHAR(100) NULL,
        msg_text TEXT NOT NULL,
        created_at DATETIME NOT NULL,
        claimed TINYINT(1) NOT NULL DEFAULT 0,
        claim_token VARCHAR(40) NULL,
        PRIMARY KEY (id),
        KEY idx_phone_claimed (phone, claimed, id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    if (mt_rand(1, 50) === 1) { $pdo->exec("DELETE FROM ci_bot_msg_buffer WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 DAY)"); }
}

// Balasan lokasi sesuai jenis sewa (radius: pribadi 20 km, perusahaan 40 km). Perusahaan dalam radius -> sambungkan ke admin.
function processLocationForType($pdo, $phone, $jarak, $tipe) {
    $jarakTeks = number_format((float)$jarak, 1, '.', '') . ' km';
    if ($tipe === 'pribadi') {
        $ongkirInfo = getOngkirByJarak($pdo, $jarak);
        $ongkirMsg  = "";
        if ($ongkirInfo && empty($ongkirInfo['out_of_range'])) {
            $ongkirMsg = "\n💰 *Estimasi Ongkir ({$jarakTeks}):*\n• Antar saja: Rp" . number_format($ongkirInfo['antar_saja'], 0, ',', '.') . "\n• Antar & jemput: Rp" . number_format($ongkirInfo['antar_jemput'], 0, ',', '.') . "\n";
        }
        if ($jarak <= 20) {
            return "Lokasi kakak berjarak *{$jarakTeks}* dari toko kami, masuk radius pengiriman untuk sewa pribadi (maks 20 km) 😊{$ongkirMsg}\nKami bisa antar langsung ke lokasi kakak. Mau lanjut booking kak?";
        }
        // Pribadi 20-40km: tawarkan switch perusahaan atau ambil sendiri
        return "Lokasi kakak berjarak *{$jarakTeks}* dari toko kami kak. Untuk sewa *pribadi*, kami hanya bisa antar maks 20 km \xf0\x9f\x99\x8f\n\nAda 2 pilihan kak:\n1. \xf0\x9f\x8f\xa2 Sewa atas nama *Perusahaan/Kantor* — bisa kami antar sampai 40 km\n2. \xf0\x9f\x8f\xa0 *Ambil sendiri ke toko* — GRATIS ongkir\n\nMau pilih yang mana kak?";
    }
    // perusahaan
    if ($jarak <= 40) {
        $nowStr = date('Y-m-d H:i:s');
        $pdo->prepare("INSERT INTO bot_paused_phones (phone, paused_by, status, created_at, updated_at) VALUES (?, 'customer', 'paused', ?, ?) ON DUPLICATE KEY UPDATE status='paused', created_at=VALUES(created_at), updated_at=VALUES(updated_at)")
            ->execute([$phone, $nowStr, $nowStr]);
        return "Lokasi kakak berjarak *{$jarakTeks}* dari toko — masih dalam jangkauan pengiriman untuk sewa perusahaan (maks 40 km) 😊\n\nUntuk jasa kirim sewa perusahaan, mohon tunggu sebentar ya kak, kami sambungkan ke admin \xf0\x9f\x99\x8f";
    }
    // Perusahaan >40km: tawarkan ongkir + ambil sendiri
    $ongkirFn = getOngkirByJarak($pdo, $jarak);
    $ongkirMsgFn = "";
    if ($ongkirFn && empty($ongkirFn['out_of_range'])) {
        $ongkirMsgFn = "\n\n\xf0\x9f\x92\xb0 *Estimasi Ongkir ({$jarakTeks}):* Antar saja Rp" . number_format($ongkirFn['antar_saja'], 0, ',', '.') . " | Antar-Jemput Rp" . number_format($ongkirFn['antar_jemput'], 0, ',', '.') . "";
    } else {
        $ongkirMsgFn = "\n\nUntuk jarak tersebut, ongkir akan dihitung khusus oleh admin kami.";
    }
    $nowStrFn = date('Y-m-d H:i:s');
    $pdo->prepare("INSERT INTO bot_paused_phones (phone, paused_by, status, created_at, updated_at) VALUES (?, 'customer', 'paused', ?, ?) ON DUPLICATE KEY UPDATE status='paused', created_at=VALUES(created_at), updated_at=VALUES(updated_at)")
        ->execute([$phone, $nowStrFn, $nowStrFn]);
    return "Lokasi kakak berjarak *{$jarakTeks}* dari toko kami.{$ongkirMsgFn}\n\nKami tetap bisa melayani pengiriman ke lokasi kakak \xf0\x9f\x9a\x97 Opsi yang tersedia:\n1. \xf0\x9f\x9a\x97 *Antar ke lokasi kakak* (dengan ongkir)\n2. \xf0\x9f\x8f\xa0 *Ambil sendiri ke toko* (GRATIS ongkir)\n\nMohon tunggu sebentar ya kak, kami sambungkan ke admin untuk konfirmasi \xf0\x9f\x99\x8f";
}

// Harga untuk sejumlah hari dari daftar tarif (periode paling spesifik; celah antar periode -> periode terdekat di bawahnya)
function priceAtDays($rows, $days) {
    $best = null;
    foreach ($rows as $r) {
        $min = (int)$r['min_qty'];
        $max = ($r['max_qty'] !== null && $r['max_qty'] !== '') ? (int)$r['max_qty'] : 999999;
        if ($days >= $min && $days <= $max && ($best === null || $min > (int)$best['min_qty'])) { $best = $r; }
    }
    if ($best === null) {
        foreach ($rows as $r) {
            if ((int)$r['min_qty'] <= $days && ($best === null || (int)$r['min_qty'] > (int)$best['min_qty'])) { $best = $r; }
        }
    }
    return $best ? (float)$best['price_per_unit'] : null;
}
// Ringkasan harga singkat (bukan tabel panjang): 1 hari, 7 hari, 30 hari per group
function formatRentalPriceCompact($prices, $specificGroup = null) {
    if (empty($prices)) return "";
    $grouped = array();
    foreach ($prices as $p) { $grouped[strtoupper(trim($p['nama_group'] ?? 'Default'))][] = $p; }
    $msg = "";
    foreach ($grouped as $grp => $rows) {
        $parts = array();
        foreach (array(1 => '1 hari', 7 => '1 minggu', 30 => '1 bulan') as $d => $label) {
            $pr = priceAtDays($rows, $d);
            if ($pr !== null) { $parts[] = "{$label}: Rp" . number_format($pr, 0, ',', '.') . "/hari"; }
        }
        if ($parts) { $msg .= "💻 *Core {$grp}* — " . implode(' • ', $parts) . "\n"; }
    }
    if ($msg === "") return "";
    return "Harga sewanya (makin lama makin murah per harinya):\n" . $msg . "_Belum termasuk deposit Rp700.000 (dikembalikan) & ongkir kalau diantar._\n";
}

// Kirim balasan ala manusia: bila mengandung "|||" (atau sangat panjang) dipecah jadi beberapa pesan pendek dengan jeda mengetik
function sendWAHuman($phone, $reply, $token, $url) {
    $reply = trim($reply);
    $parts = preg_split('/\s*\|\|\|\s*/u', $reply, -1, PREG_SPLIT_NO_EMPTY);
    if (count($parts) === 1 && mb_strlen($reply, 'UTF-8') > 420) {
        $paras = preg_split('/\n{2,}/', $reply, -1, PREG_SPLIT_NO_EMPTY);
        if (count($paras) >= 2) {
            $parts = array(); $buf = '';
            foreach ($paras as $p) {
                if ($buf !== '' && mb_strlen($buf . "\n\n" . $p, 'UTF-8') > 300 && count($parts) < 2) { $parts[] = $buf; $buf = $p; }
                else { $buf = ($buf === '' ? $p : $buf . "\n\n" . $p); }
            }
            if ($buf !== '') { $parts[] = $buf; }
        }
    }
    $parts = array_slice($parts, 0, 4);
    $last  = 0;
    foreach ($parts as $i => $p) {
        if ($i > 0) { usleep((int)min(2500000, 900000 + mb_strlen($p, 'UTF-8') * 6000)); }
        $last = sendWA($phone, $p, $token, $url);
    }
    return $last;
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
    $msg = "💰 *HARGA SEWA LAPTOP{$titleSuffix}:*\n\n";
    
    foreach ($grouped as $grp => $items) {
        if (!$specificGroup) {
            $msg .= "💻 *Laptop Core " . $grp . ":*\n";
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
            $msg .= "• {$range}: Rp{$price}/hari\n";
        }
        $msg .= "\n";
    }
    
    $msg .= "💡 *Catatan:* Harga di atas belum termasuk deposit Rp 700.000 (dikembalikan saat laptop kembali dalam kondisi baik) dan ongkos kirim (jika diantar).\n";
    return $msg;
}

// ── BARU: Format katalog laptop jadi teks WA yang rapi ───────────
function formatLaptopCatalog($laptops, $pdo) {
    $msg = "https://wa.me/c/6281210846420\n\n"; // Link di awal untuk link preview
    $msg .= "Boleh kak! 😊\n\n";
    $msg .= "Katalog lengkap laptop sewa kami bisa langsung dicek pada link di atas. Di sana sudah ada pilihan unit, spek, dan fotonya.\n\n";
    $msg .= "Cek via website: https://istanakomputer.com\n\n";
    $msg .= "Kalo ada yang cocok atau mau tanya spesifikasi tertentu, langsung bilang ya kak!\n\n";
    $msg .= "Mau sewa untuk pribadi atau perusahaan nih?";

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
            "SELECT kode_laptop, nama_laptop, ram, hardisk, procesor, kondisi, stok, price_group
             FROM mas_laptop
             ORDER BY nama_laptop ASC
             LIMIT 50"
        )->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $stokCount = (int)($r['stok'] ?? 0);
            $stokText = ($stokCount > 0) ? "{$stokCount} unit tersedia" : "HABIS / KOSONG (jangan ditawarkan/direkomendasikan, katakan sedang kosong jika ditanya)";
            $grp = !empty($r['price_group']) ? " | Group: {$r['price_group']}" : "";
            $out[] = "[LAPTOP] {$r['kode_laptop']} {$r['nama_laptop']} | CPU:{$r['procesor']} RAM:{$r['ram']} HDD:{$r['hardisk']} Kondisi:{$r['kondisi']}{$grp} | Stok: {$stokText}";
        }
        logIt("KNOWLEDGE laptop=".count($rows));
    } catch (Exception $e) { logIt("WARN knowledge laptop: ".$e->getMessage()); }

    // Tabel harga bertingkat dari mas_harga (https://istanakomputer.com/HRIS/erp/laptop-price)
    try {
        $priceRows = filterHargaBot($pdo->query(
            "SELECT *, nama_harga as min_qty, nama_harga2 as max_qty, harga as price_per_unit
             FROM mas_harga
             ORDER BY nama_group ASC, CAST(nama_harga AS UNSIGNED) ASC"
        )->fetchAll(PDO::FETCH_ASSOC));

        if ($priceRows) {
            $groupedTiers = [];
            foreach ($priceRows as $pr) {
                $grp = strtoupper(trim($pr['nama_group'] ?? 'Default'));
                $groupedTiers[$grp][] = $pr;
            }

            $priceKnowledge = "[HARGA_SEWA] Tabel harga sewa per hari berdasarkan tipe prosesor (group) dan durasi sewa (data master resmi https://istanakomputer.com/HRIS/erp/laptop-price):\n\n";

            foreach ($groupedTiers as $grp => $tiers) {
                $priceKnowledge .= "=== DAFTAR HARGA SEWA LAPTOP CORE {$grp} ===\n";
                foreach ($tiers as $t) {
                    $min = (int)$t['min_qty'];
                    $max = ($t['max_qty'] !== null && $t['max_qty'] !== '') ? (int)$t['max_qty'] : null;
                    $hrg = number_format((float)$t['price_per_unit'], 0, ',', '.');
                    if ($max === null || $max >= 999999) {
                        $priceKnowledge .= "  - Sewa {$min} hari ke atas: Rp{$hrg}/hari\n";
                    } elseif ($min === $max) {
                        $priceKnowledge .= "  - Sewa {$min} hari: Rp{$hrg}/hari\n";
                    } else {
                        $priceKnowledge .= "  - Sewa {$min}–{$max} hari: Rp{$hrg}/hari\n";
                    }
                }
                $priceKnowledge .= "\n";
            }

            $priceKnowledge .= "ATURAN PENTING HARGA SEWA:\n"
                . "1. Jika pelanggan menanyakan laptop i3, WAJIB BERIKAN & GUNAKAN DAFTAR HARGA LAPTOP CORE I3.\n"
                . "2. Jika pelanggan menanyakan laptop i5, WAJIB BERIKAN & GUNAKAN DAFTAR HARGA LAPTOP CORE I5.\n"
                . "3. Jika pelanggan menanyakan laptop secara umum tanpa menyebutkan prosesor, sebutkan pilihan harga Core i3 dan Core i5 secara jelas atau tanyakan butuh prosesor i3 atau i5.\n"
                . "4. Cara menghitung TOTAL BIAYA yang harus dibayar pelanggan:\n"
                . "   a. Cari range hari yang cocok pada grup prosesor yang diminta (i3 / i5)\n"
                . "   b. Hitung biaya sewa: harga/hari × jumlah hari\n"
                . "   c. Tambahkan DEPOSIT Rp" . number_format(get_rental_deposit_standar(), 0, ',', '.') . " (standar, refundable/dikembalikan saat laptop kembali dalam kondisi baik)\n"
                . "   d. Tambahkan ongkir jika diantar sesuai tabel [ONGKOS_KIRIM] berdasarkan jarak pengiriman (Antar saja atau Antar & jemput). Ambil sendiri di toko = GRATIS (Rp0)\n"
                . "   TOTAL = biaya sewa + deposit Rp" . number_format(get_rental_deposit_standar(), 0, ',', '.') . " + ongkir (jika ada)\n"
                . "5. PENTING - KETENTUAN DEPOSIT & JAMINAN DOKUMEN:\n"
                . "   - Opsi Standar: Deposit Rp" . number_format(get_rental_deposit_standar(), 0, ',', '.') . " + jaminan 2 jenis dokumen fisik asli (DOKUMEN ASLI WAJIB DITAHAN selama masa sewa).\n"
                . "   - Opsi Tanpa Deposit: Jika pelanggan keberatan dengan deposit Rp" . number_format(get_rental_deposit_standar(), 0, ',', '.') . ", BISA TANPA DEPOSIT dengan menyerahkan jaminan 4 jenis dokumen fisik asli (DOKUMEN ASLI WAJIB DITAHAN selama masa sewa).\n"
                . "   - Opsi Tanpa Dokumen Jaminan: Jika pelanggan tidak bisa/tidak mau menyerahkan dokumen jaminan, BISA TANPA DOKUMEN dengan deposit uang Rp" . number_format(get_rental_deposit_ktp(), 0, ',', '.') . " (refundable).\n"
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
            foreach ($ongkirRows as $ok) {
                $minK   = (float)($ok['min_km'] ?? 0);
                $maxK   = (float)($ok['max_km'] ?? 0);
                $lbl    = !empty($ok['category_name']) ? $ok['category_name'] : "{$minK} - {$maxK} km";
                $antar  = number_format((int)($ok['field_one'] ?? 0), 0, ',', '.');
                $jemput = number_format((int)($ok['field_two'] ?? 0), 0, ',', '.');
                $ongkirKnowledge .= "- Jarak {$minK}–{$maxK} km ({$lbl}): Antar saja Rp{$antar}, Antar & Jemput Rp{$jemput}\n";
            }
            $ongkirKnowledge .= "- Ambil sendiri langsung di toko kami: GRATIS (Rp0)\n"
                . "- Jika jarak melebihi batas pengiriman standar: Sarankan ambil di toko atau konsultasikan ke admin.\n\n"
                . "ATURAN ONGKOS KIRIM:\n"
                . "1. Gunakan tarif di atas secara tepat sesuai jarak kilometer lokasi pelanggan dari toko.\n"
                . "2. 'Antar saja' adalah pengiriman satu arah ke lokasi saat mulai sewa.\n"
                . "3. 'Antar & jemput' adalah pengiriman bolak-balik (diantar saat sewa mulai dan dijemput saat masa sewa selesai).\n";
            $out[] = $ongkirKnowledge;
        }
    } catch (Exception $e) {
        logIt("WARN ongkir knowledge error: " . $e->getMessage());
    }

    // Jaminan dikelola sepenuhnya dari tabel ai_knowledge — tidak perlu query ci_erp_constants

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

function parseLocation($data) {
    // 1. If it's a native location message type from Wablas
    if (!empty($data['location'])) {
        $loc  = $data['location'];
        $lat  = $loc['latitude']  ?? $loc['lat']     ?? null;
        $lng  = $loc['longitude'] ?? $loc['lng']     ?? null;
        $name = $loc['name']      ?? $loc['address'] ?? '';
        if ($lat && $lng) return array('lat' => (float)$lat, 'lng' => (float)$lng, 'name' => $name);
    }
    
    // 2. If it is sent in a text message / link
    $msg = $data['message'] ?? '';
    if (empty($msg) && isset($data['caption'])) {
        $msg = $data['caption'];
    }
    
    // Check if it's a shortened google maps URL, resolve it first
    if (preg_match('/(maps\\.app\\.goo\\.gl|goo\\.gl\\/maps)\\/[a-zA-Z0-9_-]+/i', $msg, $matches)) {
        $resolved = resolveShortenedUrl($matches[0]);
        if ($resolved) {
            $msg = $resolved;
        }
    }
    
    // Pattern A: q=lat,lng
    if (preg_match('/[?&]q=(-?\\d+\\.\\d+),(-?\\d+\\.\\d+)/i', $msg, $m)) {
        return array('lat' => (float)$m[1], 'lng' => (float)$m[2], 'name' => '');
    }
    
    // Pattern B: ll=lat,lng
    if (preg_match('/[?&]ll=(-?\\d+\\.\\d+),(-?\\d+\\.\\d+)/i', $msg, $m)) {
        return array('lat' => (float)$m[1], 'lng' => (float)$m[2], 'name' => '');
    }
    
    // Pattern C: /@lat,lng
    if (preg_match('/\\/@(-?\\d+\\.\\d+),(-?\\d+\\.\\d+)/i', $msg, $m)) {
        return array('lat' => (float)$m[1], 'lng' => (float)$m[2], 'name' => '');
    }
    
    // Pattern D: !3d(lat)!4d(lng)
    if (preg_match('/!3d(-?\\d+\\.\\d+)!4d(-?\\d+\\.\\d+)/i', $msg, $m)) {
        return array('lat' => (float)$m[1], 'lng' => (float)$m[2], 'name' => '');
    }
    
    // Pattern E: Hash format
    if (strpos($msg, '#') !== false) {
        $parts  = explode('#', $msg);
        $lat    = null; $lng = null;
        $name   = $parts[0] ?? '';
        $alamat = $parts[1] ?? '';
        foreach ($parts as $p) {
            $p = trim($p);
            if (preg_match('/^-?\\d+\\.\\d{4,}$/', $p)) {
                if ($lat === null) $lat = (float)$p;
                elseif ($lng === null) $lng = (float)$p;
            }
        }
        if ($lat && $lng) return array('lat' => $lat, 'lng' => $lng, 'name' => $name, 'alamat' => $alamat);
    }
    
    // Pattern F: Fallback loose matching
    if (preg_match('/(-?\\d+\\.\\d+)[,|](-?\\d+\\.\\d+)/', $msg, $m)) {
        return array('lat' => (float)$m[1], 'lng' => (float)$m[2], 'name' => '');
    }
    
    return null;
}

function locationToText($loc) {
    global $pdo;
    $mapsUrl   = "https://www.google.com/maps?q={$loc['lat']},{$loc['lng']}";
    $name      = !empty($loc['name'])   ? $loc['name']   : '';
    $alamat    = !empty($loc['alamat']) ? $loc['alamat'] : '';
    $detail    = trim("$name - $alamat", ' -');
    $jarak     = hitungJarakJalan(-6.2664338, 106.8758517, (float)$loc['lat'], (float)$loc['lng']);
    $jarakTeks = number_format($jarak, 1, '.', '') . ' km';

    $ongkirTeks = "";
    if (isset($pdo) && $pdo) {
        $ongkirInfo = getOngkirByJarak($pdo, $jarak);
        if ($ongkirInfo && empty($ongkirInfo['out_of_range'])) {
            $ongkirTeks = " | Ongkir: Antar Saja Rp" . number_format($ongkirInfo['antar_saja'], 0, ',', '.') . ", Antar & Jemput Rp" . number_format($ongkirInfo['antar_jemput'], 0, ',', '.');
        }
    }

    if ($jarak <= 20) {
        $statusAntar = "BISA diantar (radius $jarakTeks, dalam jangkauan sewa pribadi 20km maupun perusahaan 40km)" . $ongkirTeks;
    } elseif ($jarak <= 40) {
        $statusAntar = "BISA diantar untuk PERUSAHAAN (radius $jarakTeks, dalam jangkauan 40km)" . $ongkirTeks . ". Namun TIDAK BISA untuk sewa PRIBADI (max 20km). Perlu sambungkan ke admin.";
    } else {
        $statusAntar = "TIDAK BISA diantar (jarak $jarakTeks melebihi batas maksimal 40km).";
    }

    return "[Lokasi: $detail] Koordinat: {$loc['lat']}, {$loc['lng']} | Maps: $mapsUrl | Jarak dari toko: $jarakTeks | Status antar: $statusAntar";
}

function hitungJarak($lat1, $lng1, $lat2, $lng2) {
    $R    = 6371;
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a    = sin($dLat/2)*sin($dLat/2) + cos(deg2rad($lat1))*cos(deg2rad($lat2))*sin($dLng/2)*sin($dLng/2);
    return $R * 2 * atan2(sqrt($a), sqrt(1 - $a));
}

// Jarak tempuh BERKENDARA (rute jalan) dari toko ke tujuan — sama seperti kalkulator ongkir di form sewa (OSRM).
// hitungJarak() di atas = garis lurus (Haversine): selalu lebih pendek dari jarak jalan (biasanya 20-40%),
// sehingga bisa selisih 1-3 km dibanding Google Maps / form sewa. Bila OSRM gagal: Haversine x 1.35 (faktor jalan darat).
function hitungJarakJalan($lat1, $lng1, $lat2, $lng2) {
    static $cache = array();
    $key = round($lat1, 5) . ',' . round($lng1, 5) . '>' . round($lat2, 5) . ',' . round($lng2, 5);
    if (isset($cache[$key])) {
        return $cache[$key];
    }

    $lurus = hitungJarak($lat1, $lng1, $lat2, $lng2);
    $km    = null;

    $url = "https://router.project-osrm.org/route/v1/driving/{$lng1},{$lat1};{$lng2},{$lat2}?overview=false";
    $ch  = curl_init($url);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 4,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_HTTPHEADER     => array('User-Agent: IstanaKomputerBot/1.0 (istanakomputer.com)'),
    ));
    $res  = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($res !== false && $code === 200) {
        $j = json_decode($res, true);
        if (!empty($j['routes'][0]['distance'])) {
            $km = round(((float)$j['routes'][0]['distance']) / 1000, 1);
        }
    }

    if ($km === null || $km < $lurus) {          // OSRM gagal / hasil tidak masuk akal
        $km = round($lurus * 1.35, 1);
        logIt("JARAK fallback: lurus=" . round($lurus, 1) . " km x1.35 => $km km");
    } else {
        logIt("JARAK OSRM: lurus=" . round($lurus, 1) . " km, jalan=$km km");
    }
    return $cache[$key] = $km;
}

function geocodeAddress($address) {
    $url = 'https://nominatim.openstreetmap.org/search?'
         . http_build_query([
             'q'              => $address,
             'format'         => 'json',
             'limit'          => 1,
             'countrycodes'   => 'id',
             'addressdetails' => 1,
         ]);

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 8,
        CURLOPT_HTTPHEADER     => ['User-Agent: IstanaKomputerBot/1.0 (istanakomputer.com)'],
    ]);
    $raw = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);

    if ($err || empty($raw)) {
        logIt("GEOCODE error: $err");
        return null;
    }

    $data = json_decode($raw, true);
    if (empty($data) || !isset($data[0]['lat'], $data[0]['lon'])) {
        logIt("GEOCODE: alamat tidak ditemukan - '$address'");
        return null;
    }

    return [
        'lat'          => (float) $data[0]['lat'],
        'lng'          => (float) $data[0]['lon'],
        'display_name' => $data[0]['display_name'] ?? $address,
    ];
}

function looksLikeFullAddress($text) {
    $text = trim($text);
    if (mb_strlen($text) < 15) return false;
    if (!preg_match('/\d/', $text)) return false;

    $keywords = ['jl.', 'jl ', 'jalan', 'gg.', 'gg ', 'gang', 'no.', 'rt.', 'rt ', 'rw.', 'rw ',
                 'kec.', 'kec ', 'kecamatan', 'kel.', 'kel ', 'kelurahan', 'kabupaten', 'kota',
                 'komplek', 'kompleks', 'perum', 'blok'];
    $lower = strtolower($text);
    foreach ($keywords as $kw) {
        if (strpos($lower, $kw) !== false) return true;
    }
    return false;
}

function getOngkirRanges($pdo) {
    if (!$pdo) return [];
    try {
        // SELECT * agar kolom jenis_penyewa ikut terbaca bila sudah ada (aman jika belum ada)
        $stmt = $pdo->query("SELECT * FROM ci_erp_constants WHERE type='biaya_kirim' ORDER BY min_km ASC, constants_id ASC");
        $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

        // Bot melayani calon penyewa umum => tarif 'semua' + 'pribadi'.
        // Tarif 'pribadi' menggantikan tarif 'semua' pada rentang jarak yang sama; tarif 'perusahaan' tidak dipakai.
        $specific = [];
        foreach ($rows as $r) {
            if (strtolower(trim((string)($r['jenis_penyewa'] ?? 'semua'))) === 'pribadi') {
                $specific[(float)$r['min_km'] . '-' . (float)$r['max_km']] = true;
            }
        }
        $out = [];
        foreach ($rows as $r) {
            $j = strtolower(trim((string)($r['jenis_penyewa'] ?? 'semua')));
            if ($j === 'perusahaan') continue;
            if ($j !== 'pribadi' && isset($specific[(float)$r['min_km'] . '-' . (float)$r['max_km']])) continue;
            $out[] = $r;
        }
        return $out;
    } catch (Exception $e) {
        logIt("WARN getOngkirRanges error: " . $e->getMessage());
        return [];
    }
}

function getOngkirByJarak($pdo, $jarakKm) {
    $ranges = getOngkirRanges($pdo);
    if (empty($ranges)) return null;

    $jarak = (float)$jarakKm;
    // Jika jarak berada di bawah atau sama dengan max_km tier pertama (misal 0 km s/d 1 km), masukkan ke tier pertama
    $first = $ranges[0];
    $firstMin = (float)($first['min_km'] ?? 0);
    $firstMax = (float)($first['max_km'] ?? 0);
    if ($jarak <= $firstMax) {
        return [
            'min_km'       => $firstMin,
            'max_km'       => $firstMax,
            'name'         => $first['category_name'],
            'antar_saja'   => (int)($first['field_one'] ?? 0),
            'antar_jemput' => (int)($first['field_two'] ?? 0),
            'out_of_range' => false
        ];
    }

    foreach ($ranges as $r) {
        $min = (float)($r['min_km'] ?? 0);
        $max = (float)($r['max_km'] ?? 0);
        if ($jarak >= $min && ($max == 0 || $jarak <= $max)) {
            return [
                'min_km'       => $min,
                'max_km'       => $max,
                'name'         => $r['category_name'],
                'antar_saja'   => (int)($r['field_one'] ?? 0),
                'antar_jemput' => (int)($r['field_two'] ?? 0),
                'out_of_range' => false
            ];
        }
    }
    $last = end($ranges);
    return [
        'min_km'       => (float)($last['min_km'] ?? 0),
        'max_km'       => (float)($last['max_km'] ?? 0),
        'name'         => 'Di luar jangkauan standar',
        'antar_saja'   => 0,
        'antar_jemput' => 0,
        'out_of_range' => true
    ];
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
    $stmt = $pdo->prepare("SELECT company_id, user_type FROM ci_erp_users WHERE user_id=? LIMIT 1");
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
    $url   = ($type==='bisnis') ? 'https://istanakomputer.com/HRIS/erp/expense-list' : 'https://istanakomputer.com/HRIS/erp/personal-expense';
    $icon  = ($type==='bisnis') ? '💼' : '🏠';
    $msg   = "✅ *Tersimpan! ($icon ".ucfirst($type).")*\n".str_repeat('─',25)."\n";
    foreach ($results as $r) { $msg .= "• {$r['desc']} — ".expFmt($r['amount'])."\n  📂 {$r['category']}\n"; }
    if (count($results)>1) { $msg .= str_repeat('─',25)."\n💰 *Total: ".expFmt($total)."*\n"; }
    $msg .= "\n📊 ".$url;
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

