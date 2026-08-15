<?php

namespace App\Controllers\Mobile;

use Dompdf\Dompdf;
use Dompdf\Options;
use App\Libraries\FlipService;

class AiController extends BaseMobileController
{
    public function ai_bot()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        $message = $this->request->getPost('message');
        $user_id = $this->request->getPost('user_id');

        if (!$message) {
            return $this->respond(['status' => false, 'message' => 'Message is required'], 400);
        }

        try {
            $db = \Config\Database::connect();

            // 1. Get Knowledge Base (Only active)
            $knowledge_rows = $db->table('ai_knowledge')
                ->select('kategori, judul, isi')
                ->where('aktif', 1)
                ->get()
                ->getResultArray();

            $knowledge_context = "KNOWLEDGE BASE FOXGEEN:\n";
            foreach ($knowledge_rows as $row) {
                $knowledge_context .= "- [{$row['kategori']}] {$row['judul']}: {$row['isi']}\n";
            }

            // 2. Get Laptop Availability
            $laptop_rows = $db->table('data_laptop')
                ->select('merek, tipe, harga_per_hari, status')
                ->where('status', 'tersedia')
                ->limit(20)
                ->get()
                ->getResultArray();

            $laptop_context = "STOK LAPTOP TERSEDIA:\n";
            foreach ($laptop_rows as $row) {
                $laptop_context .= "- {$row['merek']} {$row['tipe']} - Harga: Rp " . number_format($row['harga_per_hari'], 0, ',', '.') . "/hari\n";
            }

            // 3. Construct System Prompt
            $system_prompt = "Kamu adalah Foxia, Asisten AI Pintar dari Foxgeen (Platform Rental Laptop). 
Jawablah pertanyaan pengguna dengan ramah, profesional, dan informatif berdasarkan data berikut:

$knowledge_context

$laptop_context

INSTRUKSI PENTING:
- Gunakan bahasa Indonesia yang sopan.
- Jika ditanya stok laptop, berikan pilihan dari daftar stok tersedia di atas.
- Jika data tidak ada di knowledge base, jawab sesuai kemampuan umum namun tetap arahkan untuk menghubungi Admin Foxgeen jika perlu.
- Jangan sebutkan 'berdasarkan data yang saya terima' atau hal teknis lainnya. Langsung jawab seperti asisten manusia.";

            $apiKey = getenv('GEMINI_API_KEY');
            if (!$apiKey || $apiKey == 'GEMINI_API_KEY') {
                $apiKey = "AIzaSyBULDfaPYa7CR5xOe5CB7lLL0Q6CCWC5Zg";
            }

            $url = "https://generativelanguage.googleapis.com/v1/models/gemini-1.5-flash:generateContent?key=" . $apiKey;

            $payload = [
                "contents" => [
                    [
                        "role" => "user",
                        "parts" => [["text" => "INSTRUKSI SISTEM: $system_prompt"]]
                    ],
                    [
                        "role" => "model",
                        "parts" => [["text" => "Saya adalah FoxBot, asisten cerdas Foxgeen. Saya siap membantu Anda sesuai instruksi."]]
                    ],
                    [
                        "role" => "user",
                        "parts" => [["text" => $message]]
                    ]
                ],
                "generationConfig" => [
                    "temperature" => 0.7,
                    "maxOutputTokens" => 800,
                ]
            ];

            $ch = curl_init($url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);

            $raw_response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($httpCode !== 200) {
                // Try v1beta if v1 fails (404)
                if ($httpCode === 404) {
                    $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=" . $apiKey;
                    // ... (Minimal retry logic or just error out)
                }

                $err_data = json_decode($raw_response, true);
                $err_msg = $err_data['error']['message'] ?? "HTTP $httpCode";
                return $this->respond([
                    'status' => false,
                    'message' => 'AI Service unavailable (Gemini): ' . $err_msg
                ], 500);
            }

            $result = json_decode($raw_response, true);
            $ai_text = $result['candidates'][0]['content']['parts'][0]['text'] ?? "Maaf, saya sedang tidak bisa merespon.";

            return $this->respond([
                'status' => true,
                'data' => [
                    'reply' => $ai_text
                ]
            ]);
        } catch (\Exception $e) {
            return $this->respond(['status' => false, 'message' => $e->getMessage()], 500);
        }
    }


    public function get_ai_knowledge()
    {
        try {
            $limit = $this->request->getGet('limit') ?: 10;
            $page  = $this->request->getGet('page') ?: 1;
            $offset = ($page - 1) * $limit;
            $search = $this->request->getGet('search');

            $knowledgeModel = new \App\Models\AIKnowledgeModel();
            
            $builder = $knowledgeModel->where('aktif', 1);

            if ($search) {
                $builder->groupStart()
                        ->like('judul', $search)
                        ->orLike('isi', $search)
                        ->orLike('kategori', $search)
                        ->groupEnd();
            }

            $total = $builder->countAllResults(false);
            $list  = $builder->orderBy('kategori', 'ASC')
                             ->orderBy('judul', 'ASC')
                             ->limit($limit, $offset)
                             ->findAll();

            return $this->respond([
                'status' => true,
                'data'   => $list,
                'pagination' => [
                    'total' => $total,
                    'limit' => (int)$limit,
                    'page'  => (int)$page
                ]
            ]);
        } catch (\Exception $e) {
            return $this->respond([
                'status'  => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }


    public function save_ai_knowledge()
    {
        try {
            $id       = $this->request->getPost('id');
            $kategori = $this->request->getPost('kategori');
            $judul    = $this->request->getPost('judul');
            $isi      = $this->request->getPost('isi');
            $user_id  = $this->request->getPost('user_id');

            if (!$kategori || !$judul || !$isi) {
                return $this->respond([
                    'status'  => false,
                    'message' => 'Kategori, Judul, dan Isi wajib diisi'
                ], 400);
            }

            $knowledgeModel = new \App\Models\AIKnowledgeModel();
            
            $data = [
                'kategori'   => $kategori,
                'judul'      => $judul,
                'isi'        => $isi,
                'user_id'    => $user_id,
                'aktif'      => 1,
                'updated_at' => date('Y-m-d H:i:s'),
            ];

            if ($id) {
                $knowledgeModel->update($id, $data);
                $message = 'Knowledge berhasil diperbarui';
            } else {
                $data['created_at'] = date('Y-m-d H:i:s');
                $knowledgeModel->insert($data);
                $message = 'Knowledge berhasil ditambahkan';
            }

            return $this->respond([
                'status'  => true,
                'message' => $message
            ]);
        } catch (\Exception $e) {
            return $this->respond([
                'status'  => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }


    public function delete_ai_knowledge()
    {
        try {
            $id = $this->request->getPost('id');
            if (!$id) {
                return $this->respond([
                    'status'  => false,
                    'message' => 'ID required'
                ], 400);
            }

            $knowledgeModel = new \App\Models\AIKnowledgeModel();
            $knowledgeModel->update($id, ['aktif' => 0]);

            return $this->respond([
                'status'  => true,
                'message' => 'Knowledge berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            return $this->respond([
                'status'  => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }


    public function ai_chat_isn_history()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        $user_id = $this->request->getVar('user_id');
        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
        }

        if (!$this->check_super_admin($user_id)) {
            return $this->respond(['status' => false, 'message' => 'Akses ditolak. Hanya Super Admin yang bisa mengakses.'], 403);
        }

        $chatModel = new \App\Models\AIAssistantModel();
        $sessionId = 'isn_ai_user_' . $user_id;

        $history = array_reverse(
            $chatModel->getHistory($sessionId, 20, 'isn_ai')
        );

        $db = \Config\Database::connect();
        $user = $db->table('ci_erp_users')->where('user_id', $user_id)->get()->getRowArray();

        return $this->respond([
            'status' => true,
            'history' => $history,
            'user_info' => [
                'first_name' => $user['first_name'] ?? 'Super Admin',
                'last_name' => $user['last_name'] ?? '',
            ]
        ], 200);
    }


    public function ai_chat_isn_clear()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        $user_id = $this->request->getPost('user_id');
        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
        }

        if (!$this->check_super_admin($user_id)) {
            return $this->respond(['status' => false, 'message' => 'Akses ditolak. Hanya Super Admin yang bisa mengakses.'], 403);
        }

        $sessionId = 'isn_ai_user_' . $user_id;
        $db = \Config\Database::connect();
        $db->query("DELETE FROM ai_chat_history WHERE session_id = ? AND source = 'isn_ai'", [$sessionId]);

        return $this->respond([
            'status' => true,
            'message' => 'Riwayat chat berhasil dikosongkan.'
        ], 200);
    }


    public function ai_chat_isn_send()
    {
        error_reporting(0);
        ini_set('display_errors', '0');

        $user_id = $this->request->getPost('user_id');
        $message = trim($this->request->getPost('message') ?? '');

        if (!$user_id) {
            return $this->respond(['status' => false, 'message' => 'User ID is required'], 400);
        }

        if (empty($message)) {
            return $this->respond(['status' => false, 'message' => 'Pesan tidak boleh kosong'], 400);
        }

        if (!$this->check_super_admin($user_id)) {
            return $this->respond(['status' => false, 'message' => 'Akses ditolak. Hanya Super Admin yang bisa mengakses.'], 403);
        }

        $chatModel = new \App\Models\AIAssistantModel();
        $sessionId = 'isn_ai_user_' . $user_id;

        // Simpan pesan user
        $chatModel->saveMessage($sessionId, 'user', $message, 'isn_ai');

        // Load config dynamically
        $aiKey = '';
        $modelName = '';
        $endpointUrl = '';
        $useConfigApi = false;

        $configFile = ROOTPATH . '../bot/bot_config.json';
        if (!file_exists($configFile)) {
            $configFile = 'c:/laragon/www/ISKOM/bot/bot_config.json';
        }

        if (file_exists($configFile)) {
            $content = file_get_contents($configFile);
            $cfg = json_decode($content, true);
            if ($cfg && isset($cfg['provider'])) {
                $provider = $cfg['provider'];
                $provCfg  = $cfg['providers'][$provider] ?? [];
                $aiKey       = $provCfg['api_key'] ?? '';
                $modelName   = $provCfg['model'] ?? '';
                $endpointUrl = $provCfg['endpoint'] ?? '';
                if (!empty($aiKey) && !empty($endpointUrl)) {
                    $useConfigApi = true;
                }
            }
        }

        if (!$useConfigApi) {
            $aiKey = env('GEMINI_API_KEY', '');
        }

        if (empty($aiKey)) {
            $reply = 'Konfigurasi Gemini API Key tidak ditemukan.';
            $chatModel->saveMessage($sessionId, 'ai', $reply, 'isn_ai');
            return $this->respond([
                'status' => true,
                'data' => ['reply' => $reply]
            ], 200);
        }

        $db = \Config\Database::connect();
        $sqlQuery = "";
        $queryResult = null;
        $errorMsg = "";
        $attempt = 0;

        while ($attempt < 2) {
            $sqlQuery = $this->_mobileGenerateSQL($message, $errorMsg, $aiKey, $modelName, $endpointUrl, $useConfigApi);
            if (empty($sqlQuery)) {
                break;
            }

            // Validasi keamanan query
            $cleanedSql = trim($sqlQuery);
            if (preg_match('/^```sql\s*(.+?)\s*```$/is', $cleanedSql, $matches)) {
                $cleanedSql = trim($matches[1]);
            } else if (preg_match('/^```\s*(.+?)\s*```$/is', $cleanedSql, $matches)) {
                $cleanedSql = trim($matches[1]);
            }
            $cleanedSql = rtrim($cleanedSql, ';');

            $checkSql = preg_replace('!/\*.*?\*/!s', '', $cleanedSql);
            $checkSql = preg_replace('/(--|#).*$/m', '', $checkSql);
            $checkSql = trim($checkSql);

            $isSelect = preg_match('/^\s*SELECT\b/i', $checkSql);
            $hasWrite = preg_match('/\b(INSERT|UPDATE|DELETE|DROP|ALTER|TRUNCATE|REPLACE|CREATE|GRANT|REVOKE)\b/i', $checkSql);

            if (!$isSelect || $hasWrite) {
                $errorMsg = "Kueri harus diawali dengan SELECT dan tidak boleh melakukan modifikasi data (INSERT, UPDATE, DELETE, dll).";
                $attempt++;
                continue;
            }

            try {
                $query = $db->query($cleanedSql);
                $queryResult = $query->getResultArray();
                $sqlQuery = $cleanedSql; // Simpan query sukses
                break; // Keluar dari loop jika sukses
            } catch (\Throwable $e) {
                $errorMsg = $e->getMessage();
                $attempt++;
            }
        }

        if ($queryResult === null) {
            $reply = "Maaf, saya tidak dapat membuat query database yang valid untuk pertanyaan Anda.\n"
                   . "Detail kesalahan: " . ($errorMsg ?: 'Forbidden query pattern');
            if (!empty($sqlQuery)) {
                $reply .= "\nQuery dicoba: `" . $sqlQuery . "`";
            }
            $chatModel->saveMessage($sessionId, 'ai', $reply, 'isn_ai');
            return $this->respond([
                'status' => true,
                'data' => ['reply' => $reply]
            ], 200);
        }

        // Formulasikan balasan
        $reply = $this->_mobileFormulateResponse($message, $sqlQuery, $queryResult, $aiKey, $modelName, $endpointUrl, $useConfigApi);

        // Simpan balasan AI
        $chatModel->saveMessage($sessionId, 'ai', $reply, 'isn_ai');

        return $this->respond([
            'status' => true,
            'data' => [
                'reply' => $reply,
                'session' => $sessionId
            ]
        ], 200);
    }


    private function _mobileGenerateSQL(string $userMsg, string $previousError, string $aiKey, string $modelName, string $endpointUrl, bool $useConfigApi): string
    {
        $schemaInstruction = "Kamu adalah Database Expert untuk aplikasi HRIS & ERP. Tugasmu adalah menulis satu query SQL SELECT MySQL yang valid untuk menjawab pertanyaan user.\n\n"
            . "DAFTAR TABEL & KOLOM UTAMA:\n"
            . "1. ci_erp_users (Semua pengguna/karyawan/klien/perusahaan):\n"
            . "   - user_id (primary key)\n"
            . "   - user_role_id (role ID, 0 untuk super admin, atau joins dengan ci_user_roles.role_id)\n"
            . "   - user_type ('staff', 'customer', 'company', 'super_user')\n"
            . "   - company_id (company ID, atau user_id dari company)\n"
            . "   - first_name, last_name, email, username, gender, is_active, created_at\n"
            . "2. ci_erp_users_details (Detail karyawan):\n"
            . "   - user_id (joins dengan ci_erp_users.user_id)\n"
            . "   - employee_id (text ID/NIK karyawan)\n"
            . "   - department_id (joins dengan ci_departments.department_id)\n"
            . "   - designation_id (joins dengan ci_designations.designation_id)\n"
            . "   - basic_salary, date_of_joining, date_of_birth, marital_status\n"
            . "3. ci_departments (Departemen):\n"
            . "   - department_id, department_name, company_id\n"
            . "4. ci_designations (Designation/Jabatan):\n"
            . "   - designation_id, designation_name, department_id\n"
            . "5. ci_timesheet (Presensi/Kehadiran):\n"
            . "   - employee_id (joins dengan ci_erp_users.user_id)\n"
            . "   - attendance_date, clock_in, clock_out, total_work\n"
            . "6. ci_projects_timelogs (Work log/Timelog proyek):\n"
            . "   - project_id, employee_id, start_date, end_date, total_hours, timelogs_memo\n"
            . "7. ci_projects (Proyek):\n"
            . "   - project_id, title, client_id, start_date, end_date, status\n"
            . "8. ci_tasks (Tugas):\n"
            . "   - task_id, project_id, task_name, start_date, end_date, task_status\n"
            . "9. ci_finance_transactions (Transaksi keuangan):\n"
            . "   - transaction_id, entity_category_id, transaction_date, amount, transaction_type ('income', 'expense'), reference\n"
            . "10. ci_rentals (Sewa laptop):\n"
            . "    - rental_id, invoice_number, jenis_sewa ('pribadi', 'perusahaan'), total_laptop, grand_total, biaya_kirim, status_pembayaran\n\n"
            . "ATURAN KUERI:\n"
            . "- HANYA hasilkan raw SQL query SELECT yang valid untuk MySQL.\n"
            . "- Jangan menulis penjelasan, jangan menggunakan markdown block (```sql ... ```), cukup mulai dengan kata SELECT.\n"
            . "- Selalu gunakan JOIN yang tepat antara ci_erp_users dan ci_erp_users_details menggunakan user_id jika menanyakan nama karyawan sekaligus detail gaji/departemen/jabatan.\n"
            . "- Batasi hasil query maksimal 50 baris dengan 'LIMIT 50' untuk menghindari ukuran data berlebih.\n";

        if (!empty($previousError)) {
            $schemaInstruction .= "\n\nPENTING: Query sebelumnya menghasilkan error database berikut: '{$previousError}'. Tolong koreksi query Anda agar tidak menghasilkan error tersebut.";
        }

        return $this->_mobileRequestAI($schemaInstruction, "Pertanyaan User: " . $userMsg, 0.1, 300, $aiKey, $modelName, $endpointUrl, $useConfigApi);
    }


    private function _mobileFormulateResponse(string $userMsg, string $sqlQuery, array $results, string $aiKey, string $modelName, string $endpointUrl, bool $useConfigApi): string
    {
        $resultJson = json_encode($results, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        $systemPrompt = "Kamu adalah Chat AI ISN, asisten AI database HRIS & ERP ISN. Tugasmu adalah menyajikan data hasil query SQL kepada Super Admin dengan format HTML yang sangat bersih, profesional, dan to-the-point.\n\n"
            . "Pertanyaan User: {$userMsg}\n"
            . "Query SQL: {$sqlQuery}\n"
            . "Hasil Database (JSON):\n"
            . "{$resultJson}\n\n"
            . "ATURAN FORMAT JAWABAN (WAJIB DIIKUTI):\n"
            . "1. FORMAT HTML WAJIB: Seluruh jawaban wajib menggunakan format HTML standar. DILARANG menggunakan markdown (seperti '**' untuk bold, atau '-' untuk list, atau '\\n' untuk line break). Gunakan tag HTML berikut:\n"
            . "   - Gunakan <b>teks</b> untuk menebalkan teks.\n"
            . "   - Gunakan <br> untuk baris baru (newline).\n"
            . "   - Gunakan <ul> dan <li> untuk daftar poin/bullet list.\n"
            . "   - Gunakan <ol> dan <li> untuk daftar angka/numbered list.\n"
            . "2. JAWAB LANGSUNG & ALAMI: Jangan gunakan kalimat pembuka klise/robotik seperti 'Berdasarkan hasil query...' atau 'Berikut adalah jawaban Anda...'. Jawab langsung ke inti pertanyaan user secara ramah dan natural dalam Bahasa Indonesia.\n"
            . "3. SAPAAN & TES: Jika pertanyaan hanya berupa sapaan/tes (seperti 'tes', 'test', 'halo', 'hi', dll), balas dengan sapaan ramah dan tawarkan bantuan mencari data database secara langsung.\n"
            . "4. DATA TIDAK DITEMUKAN: Jika hasil database kosong (empty array []), sampaikan secara singkat dan sopan bahwa data tidak ditemukan/kosong (contoh: 'Tidak ada data karyawan yang berulang tahun pada bulan ini.'). Jangan memberikan penjelasan teknis database yang rumit kepada user.\n"
            . "5. DILARANG KERAS MENGGUNAKAN TABEL: Jangan gunakan tabel HTML atau tabel markdown (karakter '|' atau '---'). Gantilah dengan menyajikan data dalam bentuk daftar HTML (<ol> atau <ul>) yang bersih, berjarak, dan mudah dibaca.\n"
            . "6. FORMAT DATA INDIVIDUAL: Untuk setiap item data dalam list, tulis secara jelas berurutan menggunakan tag <li>. Gunakan cetak tebal (seperti '<b>Nama</b>: ...') pada label informasi agar mudah dipindai mata.\n"
            . "7. FORMAT NOMINAL: Konversikan setiap angka nominal uang atau gaji menjadi format Rupiah yang rapi (contoh: Rp 5.000.000).\n"
            . "8. DETAIL QUERY DI SEMBUNYIKAN (HTML DETAILS): Sembunyikan kueri SQL di bagian paling bawah menggunakan tag HTML <details> dengan format berikut:\n"
            . "   <details class=\"mt-3 text-muted\" style=\"font-size: 0.8rem; cursor: pointer;\">\n"
            . "     <summary>Lihat Detail SQL Query</summary>\n"
            . "     <pre class=\"mt-2 bg-light p-2 rounded border text-secondary\" style=\"font-family: monospace; font-size: 0.75rem; white-space: pre-wrap;\">" . esc($sqlQuery) . "</pre>\n"
            . "   </details>\n"
            . "   Dilarang menulis teks kueri SQL di luar tag <details> tersebut.";

        return $this->_mobileRequestAI($systemPrompt, "Formulasikan jawaban berdasarkan data query", 0.5, 1500, $aiKey, $modelName, $endpointUrl, $useConfigApi);
    }


    private function _mobileRequestAI(string $systemPrompt, string $userPrompt, float $temperature, int $maxTokens, string $aiKey, string $modelName, string $endpointUrl, bool $useConfigApi): string
    {
        if ($useConfigApi) {
            // Call OpenAI-compatible API
            $payload = [
                'model'       => $modelName,
                'messages'    => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $userPrompt]
                ],
                'temperature' => $temperature,
                'max_tokens'  => $maxTokens
            ];

            $ch = curl_init($endpointUrl);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode($payload),
                CURLOPT_HTTPHEADER     => [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $aiKey
                ],
                CURLOPT_TIMEOUT        => 30,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => 0
            ]);

            $raw  = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($code !== 200) {
                $err = json_decode($raw, true);
                $msg = $err['error']['message'] ?? $raw ?? "HTTP $code";
                return "Terjadi kesalahan koneksi AI: $msg";
            }

            $res = json_decode($raw, true);
            return $res['choices'][0]['message']['content'] ?? '';
        } else {
            // Direct Gemini fallback
            $payload = [
                'contents' => [
                    [
                        'role' => 'user',
                        'parts' => [['text' => $systemPrompt . "\n\nPertanyaan/Permintaan: " . $userPrompt]]
                    ]
                ],
                'generationConfig' => [
                    'temperature' => $temperature,
                    'maxOutputTokens' => $maxTokens,
                ]
            ];

            $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=' . $aiKey;

            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode($payload),
                CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
                CURLOPT_TIMEOUT        => 25,
                CURLOPT_SSL_VERIFYPEER => false,
                CURLOPT_SSL_VERIFYHOST => 0
            ]);

            $raw  = curl_exec($ch);
            $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($code !== 200) {
                $err = json_decode($raw, true);
                $msg = $err['error']['message'] ?? $raw ?? "HTTP $code";
                return "Terjadi kesalahan koneksi AI Fallback: $msg";
            }

            $res  = json_decode($raw, true);
            $text = $res['candidates'][0]['content']['parts'][0]['text'] ?? null;
            return $text ? trim($text) : '';
        }
    }
}