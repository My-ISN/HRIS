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

        $reply = $this->_callGemini($userMsg, $knowledge, $chatHistory);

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
    private function _callGemini(string $userMsg, string $knowledge, array $history): string
    {
        if (empty($this->aiKey)) {
            return 'Konfigurasi Gemini API Key tidak ditemukan.';
        }

        $systemInstruction = "Kamu adalah asisten cerdas sewa laptop Foxgeen. Nama kamu adalah FoxBot.\n"
            . "Tugas kamu adalah membantu pelanggan menjawab pertanyaan seputar sewa laptop di Foxgeen.\n"
            . "Gunakan data knowledge base berikut sebagai referensi utama:\n\n"
            . $knowledge . "\n\n"
            . "ATURAN UTAMA:\n"
            . "1. Jawab dengan ramah, profesional, dan dalam bahasa Indonesia.\n"
            . "2. Jika pelanggan bertanya harga, sebutkan detail biaya sesuai knowledge base.\n"
            . "3. Jangan memberikan informasi di luar persewaan laptop Foxgeen.\n"
            . "4. Selalu akhiri dengan menawarkan bantuan lebih lanjut.";

        // Format history untuk Gemini (user -> user, assistant -> model)
        $geminiContents = [
            [
                'role' => 'user',
                'parts' => [['text' => "INSTRUKSI SISTEM: $systemInstruction"]]
            ],
            [
                'role' => 'model',
                'parts' => [['text' => "Saya adalah FoxBot, asisten cerdas Foxgeen. Saya mengerti instruksi Anda dan siap membantu."]]
            ]
        ];

        foreach ($history as $msg) {
            $role = ($msg['role'] === 'user') ? 'user' : 'model';
            $geminiContents[] = [
                'role' => $role,
                'parts' => [['text' => $msg['content']]]
            ];
        }

        // Tambahkan pesan user saat ini
        $geminiContents[] = [
            'role' => 'user',
            'parts' => [['text' => $userMsg]]
        ];

        $payload = [
            'contents' => $geminiContents,
            'generationConfig' => [
                'temperature' => 0.7,
                'maxOutputTokens' => 800,
            ],
        ];

        // Gunakan v1 stable
        $url = 'https://generativelanguage.googleapis.com/v1/models/gemini-1.5-flash:generateContent?key=' . $this->aiKey;

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_TIMEOUT        => 20,
        ]);

        $raw  = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $cerr = curl_error($ch);
        curl_close($ch);

        log_message('info', "Gemini Reversion HTTP=$code raw=" . substr($raw, 0, 300));

        if ($code !== 200) {
            $err = json_decode($raw, true);
            $msg = $err['error']['message'] ?? "HTTP $code";
            
            // Coba fallback ke v1beta jika v1 gagal
            if ($code === 404) {
                return $this->_callGeminiBeta($userMsg, $systemInstruction, $history);
            }
            
            return "Maaf, AI tidak bisa diakses saat ini. ($msg)";
        }

        $res  = json_decode($raw, true);
        $text = $res['candidates'][0]['content']['parts'][0]['text'] ?? null;
        return $text ? trim($text) : 'Maaf, AI tidak menghasilkan respons.';
    }

    /**
     * Fallback to v1beta
     */
    private function _callGeminiBeta(string $userMsg, string $instruction, array $history): string
    {
        $payload = [
            'system_instruction' => ['parts' => [['text' => $instruction]]],
            'contents' => [],
            'generationConfig' => ['temperature' => 0.7, 'maxOutputTokens' => 800],
        ];

        foreach ($history as $msg) {
            $role = ($msg['role'] === 'user') ? 'user' : 'model';
            $payload['contents'][] = ['role' => $role, 'parts' => [['text' => $msg['content']]]];
        }
        $payload['contents'][] = ['role' => 'user', 'parts' => [['text' => $userMsg]]];

        $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=' . $this->aiKey;

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode($payload),
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_TIMEOUT        => 20,
        ]);
        $raw = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($code !== 200) {
            $err = json_decode($raw, true);
            return "Maaf, Gemini Beta juga gagal. (" . ($err['error']['message'] ?? "HTTP $code") . ")";
        }

        $res = json_decode($raw, true);
        return $res['candidates'][0]['content']['parts'][0]['text'] ?? 'Maaf, respon kosong.';
    }

    /**
     * Panggil OpenAI API (Backup)
     */
    private function _callOpenAI(string $userMsg, string $knowledge, array $history): string
    {
        // ... (Keep as backup if needed) ...
        return "OpenAI backup mode.";
    }
}
