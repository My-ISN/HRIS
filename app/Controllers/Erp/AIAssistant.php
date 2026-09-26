<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\AIKnowledgeModel;
use App\Models\AIAssistantModel;

class AIAssistant extends BaseController
{
    private AIKnowledgeModel  $knowledgeModel;
    private AIAssistantModel  $chatModel;
    private string            $aiKey;
    private string            $sessionId;

    public function __construct()
    {
        $this->knowledgeModel = new AIKnowledgeModel();
        $this->chatModel      = new AIAssistantModel();
        $this->aiKey          = env('GEMINI_API_KEY', '');
        // Session per user login; fallback ke session PHP
        $supUser = session()->get('sup_username');
        $uid = $supUser['sup_user_id'] ?? session()->get('user_id');
        $this->sessionId      = $uid
            ? 'user_' . $uid
            : session()->get('ai_session_id') ?? $this->_makeSession();
    }

    private function _makeSession(): string
    {
        $id = 'guest_' . bin2hex(random_bytes(8));
        session()->set('ai_session_id', $id);
        return $id;
    }

    // -- GET /erp/ai ------------------------------------------------------
    public function index()
    {
        $session  = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $UsersModel = new \App\Models\UsersModel();
        $user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        $company_id = ($user_info['user_type'] == 'company') ? $user_info['user_id'] : $user_info['company_id'];

        $knowledgeStats = $this->knowledgeModel->getStats($company_id);
        $chatStats      = $this->chatModel->getDailyStats();

        // Ambil daftar knowledge untuk tab "Ngajarin AI"
        $knowledgeList  = $this->knowledgeModel
            ->where('aktif', 1)
            ->where('company_id', $company_id)
            ->orderBy('kategori')
            ->orderBy('judul')
            ->findAll();

        // Riwayat chat terbaru (10 pesan terakhir, urutan asc untuk tampil)
        $history = array_reverse(
            $this->chatModel->getHistory($this->sessionId, 10, 'web')
        );

        $data = [
            'title'          => 'AI Assistant',
            'breadcrumbs'    => 'Chat AI',
            'path_url'       => 'ai_chat',
            'knowledgeStats' => $knowledgeStats,
            'chatStats'      => $chatStats,
            'knowledgeList'  => $knowledgeList,
            'history'        => $history,
            'kategoriList'   => ['Harga', 'Laptop', 'SOP', 'FAQ', 'Info'],
        ];
        $data['subview'] = view('erp/ai/ai_chat', $data);
        return view('erp/layout/layout_main', $data);
    }

    // -- POST /erp/ai/send ------------------------------------------------
    public function send()
    {
        if (! $this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Forbidden']);
        }

        $userMsg = trim($this->request->getPost('message') ?? '');
        if (empty($userMsg)) {
            return $this->response->setJSON(['reply' => '', 'error' => 'Pesan kosong']);
        }

        // Simpan pesan user
        $this->chatModel->saveMessage($this->sessionId, 'user', $userMsg, 'web');

        // Bangun konteks
        $supUser    = session()->get('sup_username');
        $UsersModel = new \App\Models\UsersModel();
        $user_info  = $UsersModel->where('user_id', $supUser['sup_user_id'])->first();
        $company_id = ($user_info['user_type'] == 'company') ? $user_info['user_id'] : $user_info['company_id'];

        $knowledge    = $this->knowledgeModel->getForPrompt($company_id);
        $chatHistory  = $this->chatModel->getHistory($this->sessionId, 6);

        $reply = $this->_callActiveProvider($userMsg, $knowledge, $chatHistory, $company_id);

        // Simpan balasan AI
        $this->chatModel->saveMessage($this->sessionId, 'ai', $reply, 'web');

        return $this->response->setJSON([
            'reply'   => $reply,
            'session' => $this->sessionId,
        ]);
    }

    // -- POST /erp/ai/knowledge/save --------------------------------------
    public function saveKnowledge()
    {
        if (! $this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Forbidden']);
        }

        $kategori = trim($this->request->getPost('kategori') ?? '');
        $judul    = trim($this->request->getPost('judul')    ?? '');
        $isi      = trim($this->request->getPost('isi')      ?? '');

        if (!$kategori || !$judul || !$isi) {
            return $this->response->setJSON(['success' => false, 'message' => 'Semua field wajib diisi.']);
        }

        $supUser    = session()->get('sup_username');
        $userId     = (int) ($supUser['sup_user_id'] ?? session()->get('user_id') ?? 0);
        $UsersModel = new \App\Models\UsersModel();
        $user_info  = $UsersModel->where('user_id', $userId)->first();
        $company_id = ($user_info['user_type'] == 'company') ? $user_info['user_id'] : $user_info['company_id'];

        try {
            $db = \Config\Database::connect();

            // Cek apakah judul sudah ada (per company)
            $existing = $db->table('ai_knowledge')
                ->where('judul', $judul)
                ->where('aktif', 1)
                ->where('company_id', $company_id)
                ->get()->getRowArray();

            if ($existing) {
                // Update
                $ok = $db->table('ai_knowledge')->where('id', $existing['id'])->update([
                    'kategori'   => $kategori,
                    'isi'        => $isi,
                    'user_id'    => $userId,
                    'company_id' => $company_id,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            } else {
                // Insert baru
                $ok = $db->table('ai_knowledge')->insert([
                    'kategori'   => $kategori,
                    'judul'      => $judul,
                    'isi'        => $isi,
                    'aktif'      => 1,
                    'user_id'    => $userId,
                    'company_id' => $company_id,
                    'created_at' => date('Y-m-d H:i:s'),
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);
            }

            $dbError = $db->error();
            if (!$ok || !empty($dbError['code'])) {
                log_message('error', 'AI knowledge save error: ' . json_encode($dbError));
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal menyimpan ke database. Error: ' . ($dbError['message'] ?? 'unknown'),
                ]);
            }

            // Hitung stats
            $total    = $db->table('ai_knowledge')->where('aktif', 1)->countAllResults();
            $kategoriCount = $db->query("SELECT COUNT(DISTINCT kategori) c FROM ai_knowledge WHERE aktif=1")->getRow()->c;

            return $this->response->setJSON([
                'success' => true,
                'message' => "Knowledge '{$judul}' berhasil disimpan!",
                'stats'   => ['total' => $total, 'kategori' => $kategoriCount],
            ]);
        } catch (\Exception $e) {
            log_message('error', 'AI saveKnowledge exception: ' . $e->getMessage());
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Exception: ' . $e->getMessage(),
            ]);
        }
    }

    // -- POST /erp/ai/knowledge/update ------------------------------------
    public function updateKnowledge()
    {
        if (! $this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Forbidden']);
        }

        $id       = (int) $this->request->getPost('id');
        $kategori = trim($this->request->getPost('kategori') ?? '');
        $judul    = trim($this->request->getPost('judul')    ?? '');
        $isi      = trim($this->request->getPost('isi')      ?? '');

        if (!$id || !$kategori || !$judul || !$isi) {
            return $this->response->setJSON(['success' => false, 'message' => 'ID dan field lainnya wajib diisi.']);
        }

        $supUser = session()->get('sup_username');
        $userId  = (int) ($supUser['sup_user_id'] ?? session()->get('user_id') ?? 0);

        try {
            $db = \Config\Database::connect();

            // Cek keberadaan data
            $check = $db->table('ai_knowledge')->where('id', $id)->get()->getRow();
            if (!$check) {
                return $this->response->setJSON(['success' => false, 'message' => 'Data tidak ditemukan.']);
            }

            $ok = $db->table('ai_knowledge')->where('id', $id)->update([
                'kategori'   => $kategori,
                'judul'      => $judul,
                'isi'        => $isi,
                'user_id'    => $userId,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

            if (!$ok) {
                $dbError = $db->error();
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal mengupdate database: ' . ($dbError['message'] ?? 'unknown'),
                ]);
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => "Knowledge '{$judul}' berhasil diperbarui!",
            ]);
        } catch (\Exception $e) {
            return $this->response->setJSON(['success' => false, 'message' => 'Exception: ' . $e->getMessage()]);
        }
    }

    // -- POST /erp/ai/knowledge/delete ------------------------------------
    public function deleteKnowledge()
    {
        if (! $this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Forbidden']);
        }

        $id = (int) ($this->request->getPost('id') ?? 0);
        if (!$id) {
            return $this->response->setJSON(['success' => false, 'message' => 'ID tidak valid.']);
        }

        // Soft delete: set aktif=0
        $ok = $this->knowledgeModel->update($id, ['aktif' => 0]);

        return $this->response->setJSON([
            'success' => $ok,
            'message' => $ok ? 'Knowledge dihapus.' : 'Gagal menghapus.',
        ]);
    }

    // -- GET /erp/ai/knowledge/list (untuk refresh tabel tanpa reload) -----
    public function knowledgeList()
    {
        if (! $this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Forbidden']);
        }

        $list = $this->knowledgeModel
            ->where('aktif', 1)
            ->orderBy('kategori')
            ->orderBy('judul')
            ->findAll();

        return $this->response->setJSON([
            'success' => true,
            'data'    => $list,
            'stats'   => $this->knowledgeModel->getStats(),
        ]);
    }

    // -- POST /erp/ai/clear -----------------------------------------------
    public function clearHistory()
    {
        if (! $this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Forbidden']);
        }

        $db = \Config\Database::connect();
        $db->query("DELETE FROM ai_chat_history WHERE session_id = ? AND source = 'web'", [$this->sessionId]);

        return $this->response->setJSON(['success' => true]);
    }

    /**
     * Panggil Google Gemini API (Protokol GenerateContent)
     */
    /**
     * Panggil provider AI yang lagi AKTIF di konfigurasi Bot WA (ci_bot_wa_config),
     * jadi tes di /erp/ai nyerminin persis apa yang bakal dijawab bot WhatsApp.
     * Semua provider (Groq, OpenAI, Gemini, DeepSeek) dipanggil pakai format
     * OpenAI-compatible chat/completions yang sama, sesuai konfigurasi masing-masing.
     */
    private function _callActiveProvider(string $userMsg, string $knowledge, array $history, int $company_id): string
    {
        $db  = \Config\Database::connect();
        $row = $db->table('ci_bot_wa_config')->where('company_id', $company_id)->get()->getRowArray();
        $cfg = $row ? json_decode($row['config_json'], true) : [];

        $provider = $cfg['provider'] ?? 'groq';
        $provCfg  = $cfg['providers'][$provider] ?? [];
        $apiKey   = $provCfg['api_key'] ?? '';
        $model    = $provCfg['model'] ?? '';
        $endpoint = $provCfg['endpoint'] ?? '';

        if (empty($apiKey) || empty($endpoint)) {
            return "Konfigurasi AI provider ('$provider') belum lengkap. Cek dulu di menu WhatsApp Bot > pengaturan provider.";
        }

        // ── Sama persis kayak yang dipakai bot WA (buildFullKnowledge di webhook) ──
        $fullKnowledge = $this->_buildFullKnowledge($db);
        $knowText = $fullKnowledge ? implode("\n\n", $fullKnowledge) : $knowledge;

        $adminFee = isset($cfg['rental_admin_fee']) ? (int) $cfg['rental_admin_fee'] : 0;

        $system = $cfg['system_prompt'] ?? "Kamu adalah CS dari Istana Komputer, rental laptop. Balas seperti orang biasa yang lagi chat WA — singkat, santai, tidak kaku. Panggil dengan 'kak'. Jangan pakai bahasa formal atau template robot.";
        $system = trim($system);
        $system = str_replace('{customer}', 'Ini mode TES internal dari /erp/ai, bukan pelanggan asli.', $system);
        $system = str_replace('{knowledge}', $knowText, $system);
        if (strpos($system, $knowText) === false) $system .= "\n\nKnowledge:\n$knowText";

        // ── Catatan: mode tes ini nggak tau status pelanggan spesifik (baru/lama/company/lagi extend), ──
        // jadi bagian aturan yang tergantung status pelanggan itu SENGAJA di-skip di sini.
        $system .= "\n\nCATATAN MODE TES: Ini simulasi internal tanpa data pelanggan asli, jawab seolah pelanggan baru & umum bertanya.";

        $system .= "\n\nATURAN BIAYA ADMINISTRASI SEWA:";
        $system .= "\n- Biaya administrasi sewa laptop adalah Rp " . number_format($adminFee, 0, ',', '.') . " per pesanan (hanya dikenakan 1 kali di awal).";

        $system .= "\n\nATURAN KETENTUAN DEPOSIT & JAMINAN DOKUMEN (SANGAT PENTING):";
        $system .= "\nAda 3 pilihan/skema jaminan sewa laptop:";
        $depStdAIA = get_rental_deposit_standar();
        $depKtpAIA = get_rental_deposit_ktp();
        $system .= "\n1. OPSI STANDAR (Deposit Rp" . number_format($depStdAIA, 0, ',', '.') . "): Deposit uang Rp" . number_format($depStdAIA, 0, ',', '.') . " (refundable) + menyerahkan 2 jenis dokumen jaminan.";
        $system .= "\n2. OPSI TANPA DEPOSIT: Jika pelanggan keberatan dengan deposit, BISA TANPA DEPOSIT dengan menyerahkan jaminan 4 jenis dokumen.";
        $system .= "\n3. OPSI TANPA DOKUMEN JAMINAN: BISA TANPA DOKUMEN dengan deposit uang Rp" . number_format($depKtpAIA, 0, ',', '.') . " (refundable).";
        $system .= "\n- Dokumen jaminan yang sah: KTP, STNK Motor/Mobil, BPKB Motor/Mobil, Ijazah, Akte Lahir, atau KTP Direktur.";
        $system .= "\n- NPWP TIDAK BISA digunakan sebagai dokumen jaminan sewa.";

        $system .= "\n\nATURAN KERAS: JANGAN PERNAH menyebut nomor telepon/WhatsApp dalam balasan.";
        $system .= "\nATURAN KERAS: JANGAN PERNAH menebak jarak/ongkir/bisa-tidaknya pengiriman kalau pelanggan belum share lokasi.";

        $messages = [];
        foreach ($history as $msg) {
            $role = ($msg['role'] === 'user') ? 'user' : 'assistant';
            $messages[] = ['role' => $role, 'content' => $msg['content']];
        }
        $messages[] = ['role' => 'user', 'content' => $userMsg];

        // ── Bersihin history: gabung role beruntun, mulai dari 'user' (sama kayak bot WA) ──
        $cleaned = [];
        foreach ($messages as $m) {
            if (trim($m['content'] ?? '') === '') continue;
            if (!empty($cleaned) && end($cleaned)['role'] === $m['role']) {
                $last = array_pop($cleaned);
                $last['content'] .= "\n" . $m['content'];
                $cleaned[] = $last;
            } else {
                $cleaned[] = $m;
            }
        }
        while (!empty($cleaned) && $cleaned[0]['role'] !== 'user') {
            array_shift($cleaned);
        }
        if (empty($cleaned)) {
            $cleaned = [['role' => 'user', 'content' => $userMsg]];
        }

        $body = json_encode([
            'model'       => $model,
            'messages'    => array_merge([['role' => 'system', 'content' => $system]], $cleaned),
            'max_tokens'  => 800,
            'temperature' => 0.7,
        ]);

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'Authorization: Bearer ' . $apiKey],
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_TIMEOUT        => 25,
        ]);
        $raw  = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $cerr = curl_error($ch);
        curl_close($ch);

        log_message('info', "AIAssistant [$provider/$model] HTTP=$code raw=" . substr((string) $raw, 0, 300));

        if ($code !== 200 || empty($raw)) {
            $err = json_decode((string) $raw, true);
            $msg = $err['error']['message'] ?? ($cerr ?: "HTTP $code");
            return "Maaf, AI ($provider) tidak bisa diakses saat ini. ($msg)";
        }

        $res  = json_decode($raw, true);
        $text = $res['choices'][0]['message']['content'] ?? null;
        return $text ? trim($text) : 'Maaf, AI tidak menghasilkan respons.';
    }

    /**
     * Replika buildFullKnowledge() dari webhook Bot WA — narik data yang SAMA
     * (ai_knowledge, mas_laptop, mas_harga, ongkos kirim) biar /erp/ai bisa
     * jawab harga/spek laptop persis kayak bot beneran.
     */
    private function _buildFullKnowledge($db): array
    {
        $out = [];

        // 1. Knowledge umum
        try {
            $rows = $db->table('ai_knowledge')->where('aktif', 1)->orderBy('kategori')->orderBy('id')->get()->getResultArray();
            foreach ($rows as $r) {
                $out[] = "[{$r['kategori']}] {$r['judul']}:\n{$r['isi']}";
            }
        } catch (\Throwable $e) {}

        // 2. Data laptop (mas_laptop)
        try {
            $rows = $db->table('mas_laptop')->orderBy('nama_laptop', 'ASC')->limit(50)->get()->getResultArray();
            foreach ($rows as $r) {
                $stokCount = (int) ($r['stok'] ?? 0);
                $stokText = $stokCount > 0 ? "{$stokCount} unit tersedia" : "HABIS / KOSONG (jangan ditawarkan, katakan sedang kosong jika ditanya)";
                $grp = !empty($r['price_group']) ? " | Group: {$r['price_group']}" : "";
                $out[] = "[LAPTOP] {$r['kode_laptop']} {$r['nama_laptop']} | CPU:{$r['procesor']} RAM:{$r['ram']} HDD:{$r['hardisk']} Kondisi:{$r['kondisi']}{$grp} | Stok: {$stokText}";
            }
        } catch (\Throwable $e) {}

        // 3. Tabel harga bertingkat (mas_harga)
        try {
            $priceRows = $db->table('mas_harga')
                ->select('*, nama_harga as min_qty, nama_harga2 as max_qty, harga as price_per_unit', false)
                ->orderBy('nama_group', 'ASC')
                ->get()->getResultArray();

            if ($priceRows) {
                $groupedTiers = [];
                foreach ($priceRows as $pr) {
                    $grp = strtoupper(trim($pr['nama_group'] ?? 'Default'));
                    $groupedTiers[$grp][] = $pr;
                }

                $priceKnowledge = "[HARGA_SEWA] Tabel harga sewa per hari berdasarkan tipe prosesor (group) dan durasi sewa:\n\n";
                foreach ($groupedTiers as $grp => $tiers) {
                    $priceKnowledge .= "=== DAFTAR HARGA SEWA LAPTOP CORE {$grp} ===\n";
                    foreach ($tiers as $t) {
                        $min = (int) $t['min_qty'];
                        $max = ($t['max_qty'] !== null && $t['max_qty'] !== '') ? (int) $t['max_qty'] : null;
                        $hrg = number_format((float) $t['price_per_unit'], 0, ',', '.');
                        $ul  = (strtolower(trim((string) ($t['satuan'] ?? 'hari'))) === 'bulan') ? 'bulan' : 'hari'; // tarif bulanan
                        $jn  = strtolower(trim((string) ($t['jenis_harga'] ?? 'semua')));
                        $jl  = ($jn === 'pribadi') ? ' [harga Pribadi]' : (($jn === 'perusahaan') ? ' [harga Perusahaan]' : '');
                        if ($max === null || $max >= 999999) {
                            $priceKnowledge .= "  - Sewa {$min} {$ul} ke atas: Rp{$hrg}/{$ul}{$jl}\n";
                        } elseif ($min === $max) {
                            $priceKnowledge .= "  - Sewa {$min} {$ul}: Rp{$hrg}/{$ul}{$jl}\n";
                        } else {
                            $priceKnowledge .= "  - Sewa {$min}–{$max} {$ul}: Rp{$hrg}/{$ul}{$jl}\n";
                        }
                    }
                    $priceKnowledge .= "\n";
                }
                $priceKnowledge .= "ATURAN PENTING HARGA SEWA:\n"
                    . "1. Jika pelanggan tanya laptop i3, WAJIB pakai daftar harga Core i3.\n"
                    . "2. Jika pelanggan tanya laptop i5, WAJIB pakai daftar harga Core i5.\n"
                    . "3. Kalau nggak sebut prosesor, sebutkan pilihan harga i3 dan i5, atau tanya butuh yang mana.\n"
                    . "4. Total biaya = (harga/hari × jumlah hari) + deposit + ongkir (jika diantar).";
                $out[] = $priceKnowledge;
            }
        } catch (\Throwable $e) {}

        // 4. Ongkos kirim
        try {
            $ongkirRows = $db->table('ci_erp_constants')->where('type', 'biaya_kirim')->orderBy('min_km', 'ASC')->get()->getResultArray();
            if ($ongkirRows) {
                $ongkirKnowledge = "[ONGKOS_KIRIM] Tarif Ongkir berdasarkan Jarak Pengiriman:\n";
                foreach ($ongkirRows as $ok) {
                    $minK   = (float) ($ok['min_km'] ?? 0);
                    $maxK   = (float) ($ok['max_km'] ?? 0);
                    $lbl    = !empty($ok['category_name']) ? $ok['category_name'] : "{$minK} - {$maxK} km";
                    $antar  = number_format((int) ($ok['field_one'] ?? 0), 0, ',', '.');
                    $jemput = number_format((int) ($ok['field_two'] ?? 0), 0, ',', '.');
                    $jn = strtolower(trim((string) ($ok['jenis_penyewa'] ?? 'semua')));
                    $jl = ($jn === 'pribadi') ? ' [penyewa Pribadi]' : (($jn === 'perusahaan') ? ' [penyewa Perusahaan]' : '');
                    $ongkirKnowledge .= "- Jarak {$minK}–{$maxK} km ({$lbl}){$jl}: Antar saja Rp{$antar}, Antar & Jemput Rp{$jemput}\n";
                }
                $ongkirKnowledge .= "- Ambil sendiri di toko: GRATIS (Rp0)\n";
                $out[] = $ongkirKnowledge;
            }
        } catch (\Throwable $e) {}

        return $out;
    }
}
