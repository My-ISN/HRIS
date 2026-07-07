<?php

namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\AIAssistantModel;

class AIChatISN extends BaseController
{
    private AIAssistantModel  $chatModel;
    private string            $aiKey = '';
    private string            $modelName = '';
    private string            $endpointUrl = '';
    private string            $sessionId;
    private bool              $useConfigApi = false;

    public function __construct()
    {
        $this->chatModel = new AIAssistantModel();
        
        $supUser = session()->get('sup_username');
        $uid = $supUser['sup_user_id'] ?? session()->get('user_id') ?? 0;
        $this->sessionId = 'isn_ai_user_' . $uid;

        // Load config dynamically
        $configFile = ROOTPATH . '../bot/bot_config.json';
        if (!file_exists($configFile)) {
            $configFile = 'c:/laragon/www/ISKOM/bot/bot_config.json';
        }

        $exists = file_exists($configFile) ? 'YES' : 'NO';
        $content = '';
        if ($exists === 'YES') {
            $content = file_get_contents($configFile);
            $cfg = json_decode($content, true);
            if ($cfg && isset($cfg['provider'])) {
                $provider = $cfg['provider'];
                $provCfg  = $cfg['providers'][$provider] ?? [];
                $this->aiKey       = $provCfg['api_key'] ?? '';
                $this->modelName   = $provCfg['model'] ?? '';
                $this->endpointUrl = $provCfg['endpoint'] ?? '';
                if (!empty($this->aiKey) && !empty($this->endpointUrl)) {
                    $this->useConfigApi = true;
                }
            }
        }

        // Fallback to .env GEMINI_API_KEY
        if (!$this->useConfigApi) {
            $this->aiKey = env('GEMINI_API_KEY', '');
        }

        // Log debug status for diagnosis
        $logMsg = date('Y-m-d H:i:s') . " | construct: file_exists=" . $exists 
            . " len=" . strlen($content)
            . " useConfigApi=" . ($this->useConfigApi ? 'YES' : 'NO') 
            . " provider=" . $this->modelName 
            . " endpoint=" . $this->endpointUrl 
            . " key_len=" . strlen($this->aiKey) . "\n";
        file_put_contents(WRITEPATH . 'logs/ai_debug.log', $logMsg, FILE_APPEND);
    }

    public function index()
    {
        $session  = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            return redirect()->to(site_url('erp/login'));
        }

        $UsersModel = new \App\Models\UsersModel();
        $user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        
        // Hanya Super Admin yang bisa mengakses
        $is_super_admin = false;
        if ($user_info) {
            if ($user_info['user_type'] === 'super_user' || $user_info['user_type'] === 'company') {
                $is_super_admin = true;
            } else if ($user_info['user_type'] === 'staff') {
                $db = \Config\Database::connect();
                $role = $db->table('ci_staff_roles')->where('role_id', $user_info['user_role_id'])->get()->getRow();
                if ($role && strtolower($role->role_name) === 'super admin') {
                    $is_super_admin = true;
                }
            }
        }
        if (!$is_super_admin) {
            return redirect()->to(site_url('erp/desk'))->with('error', 'Akses ditolak. Menu ini hanya dapat diakses oleh Super Admin.');
        }

        // Ambil riwayat chat
        $history = array_reverse(
            $this->chatModel->getHistory($this->sessionId, 15, 'isn_ai')
        );

        $data = [
            'title'       => 'Chat AI ISN',
            'breadcrumbs' => 'Chat AI ISN',
            'path_url'    => 'ai_chat_isn',
            'history'     => $history,
            'user_info'   => $user_info,
        ];
        $data['subview'] = view('erp/ai/ai_chat_isn', $data);
        return view('erp/layout/layout_main', $data);
    }

    public function send()
    {
        if (! $this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Forbidden']);
        }

        $session  = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$session->has('sup_username')) {
            return $this->response->setJSON(['error' => 'Sesi berakhir. Silakan login kembali.']);
        }

        $UsersModel = new \App\Models\UsersModel();
        $user_info  = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        $is_super_admin = false;
        if ($user_info) {
            if ($user_info['user_type'] === 'super_user' || $user_info['user_type'] === 'company') {
                $is_super_admin = true;
            } else if ($user_info['user_type'] === 'staff') {
                $db = \Config\Database::connect();
                $role = $db->table('ci_staff_roles')->where('role_id', $user_info['user_role_id'])->get()->getRow();
                if ($role && strtolower($role->role_name) === 'super admin') {
                    $is_super_admin = true;
                }
            }
        }
        if (!$is_super_admin) {
            return $this->response->setJSON(['error' => 'Akses ditolak.']);
        }

        $userMsg = trim($this->request->getPost('message') ?? '');
        if (empty($userMsg)) {
            return $this->response->setJSON(['reply' => '', 'error' => 'Pesan kosong']);
        }

        // Simpan pesan user
        $this->chatModel->saveMessage($this->sessionId, 'user', $userMsg, 'isn_ai');

        if (empty($this->aiKey)) {
            $reply = 'Konfigurasi Gemini API Key tidak ditemukan.';
            $this->chatModel->saveMessage($this->sessionId, 'ai', $reply, 'isn_ai');
            return $this->response->setJSON(['reply' => $reply]);
        }

        // Lakukan perulangan self-healing jika query error (maks 2x percobaan)
        $db = \Config\Database::connect();
        $sqlQuery = "";
        $queryResult = null;
        $errorMsg = "";
        $attempt = 0;
        
        while ($attempt < 2) {
            $sqlQuery = $this->_generateSQL($userMsg, $errorMsg);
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

            // Hapus komentar SQL untuk mencegah bypass (multi-line dan single-line)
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

        // Jika gagal generate kueri SQL yang valid setelah 2x percobaan
        if ($queryResult === null) {
            $reply = "Maaf, saya tidak dapat membuat query database yang valid untuk pertanyaan Anda.\n"
                   . "Detail kesalahan: " . ($errorMsg ?: 'Forbidden query pattern');
            if (!empty($sqlQuery)) {
                $reply .= "\nQuery dicoba: `" . $sqlQuery . "`";
            }
            $this->chatModel->saveMessage($this->sessionId, 'ai', $reply, 'isn_ai');
            return $this->response->setJSON(['reply' => $reply]);
        }

        // Dapatkan formulasi jawaban dari Gemini berdasarkan hasil query
        $reply = $this->_formulateResponse($userMsg, $sqlQuery, $queryResult);

        // Simpan balasan AI
        $this->chatModel->saveMessage($this->sessionId, 'ai', $reply, 'isn_ai');

        return $this->response->setJSON([
            'reply'   => $reply,
            'session' => $this->sessionId,
        ]);
    }

    public function clearHistory()
    {
        if (! $this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Forbidden']);
        }

        $db = \Config\Database::connect();
        $db->query("DELETE FROM ai_chat_history WHERE session_id = ? AND source = 'isn_ai'", [$this->sessionId]);

        return $this->response->setJSON(['success' => true]);
    }

    /**
     * Memanggil Gemini untuk menghasilkan kueri SQL
     */
    private function _generateSQL(string $userMsg, string $previousError = ""): string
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

        return $this->_requestAI($schemaInstruction, "Pertanyaan User: " . $userMsg, 0.1, 300);
    }

    /**
     * Memanggil Gemini untuk memformulasikan jawaban berdasarkan hasil query
     */
    private function _formulateResponse(string $userMsg, string $sqlQuery, array $results): string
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

        return $this->_requestAI($systemPrompt, "Formulasikan jawaban berdasarkan data query", 0.5, 1500);
    }

    private function _requestAI(string $systemPrompt, string $userPrompt, float $temperature = 0.5, int $maxTokens = 800): string
    {
        if ($this->useConfigApi) {
            // Call OpenAI-compatible API (e.g. DeepSeek, Groq, OpenAI)
            $payload = [
                'model'       => $this->modelName,
                'messages'    => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $userPrompt]
                ],
                'temperature' => $temperature,
                'max_tokens'  => $maxTokens
            ];

            $ch = curl_init($this->endpointUrl);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode($payload),
                CURLOPT_HTTPHEADER     => [
                    'Content-Type: application/json',
                    'Authorization: Bearer ' . $this->aiKey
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
                file_put_contents(
                    WRITEPATH . 'logs/ai_debug.log',
                    date('Y-m-d H:i:s') . " | config API error: " . $msg . " code=" . $code . "\n",
                    FILE_APPEND
                );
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

              $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent?key=' . $this->aiKey;

              $ch = curl_init($url);
              curl_setopt_array($ch, [
                  CURLOPT_RETURNTRANSFER => true,
                  CURLOPT_POST           => true,
                  CURLOPT_POSTFIELDS     => json_encode($payload),
                  CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
                  CURLOPT_TIMEOUT        => 25,
              ]);

              $raw  = curl_exec($ch);
              $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
              curl_close($ch);

              if ($code !== 200) {
                  $err = json_decode($raw, true);
                  $msg = $err['error']['message'] ?? $raw ?? "HTTP $code";
                  file_put_contents(
                      WRITEPATH . 'logs/ai_debug.log',
                      date('Y-m-d H:i:s') . " | fallback error: " . $msg . " code=" . $code . "\n",
                      FILE_APPEND
                  );
                  return "Terjadi kesalahan koneksi AI Fallback: $msg";
              }

              $res  = json_decode($raw, true);
              $text = $res['candidates'][0]['content']['parts'][0]['text'] ?? null;
              return $text ? trim($text) : '';
          }
      }
  }
