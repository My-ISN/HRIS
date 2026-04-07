<?php

namespace App\Models;

use CodeIgniter\Model;

class AIAssistantModel extends Model
{
    protected $table      = 'ai_chat_history';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useAutoIncrement  = true;
    protected $allowedFields     = ['session_id', 'source', 'role', 'content'];
    protected $useTimestamps     = true;
    protected $createdField      = 'created_at';
    protected $updatedField      = false;   // tidak ada updated_at di tabel history

    // -- Simpan satu pesan ------------------------------------------------
    public function saveMessage(string $sessionId, string $role, string $content, string $source = 'web'): void
    {
        $this->insert([
            'session_id' => $sessionId,
            'source'     => $source,
            'role'       => $role,
            'content'    => $content,
        ]);
    }

    // -- Ambil history N pesan terakhir -----------------------------------
    public function getHistory(string $sessionId, int $limit = 10, string $source = 'web'): array
    {
        $limit = max(1, (int) $limit);
        return $this->where('session_id', $sessionId)
                    ->where('source', $source)
                    ->orderBy('created_at', 'DESC')
                    ->limit($limit)
                    ->findAll();
    }

    // -- Ambil history diformat untuk Gemini (multi-turn) -----------------
    public function getHistoryForGemini(string $sessionId, int $limit = 6): array
    {
        $rows    = $this->getHistory($sessionId, $limit, 'web');
        $history = [];
        foreach (array_reverse($rows) as $row) {
            $history[] = [
                'role'  => $row['role'] === 'user' ? 'user' : 'model',
                'parts' => [['text' => $row['content']]],
            ];
        }
        return $history;
    }

    // -- Statistik harian -------------------------------------------------
    public function getDailyStats(): array
    {
        $db = \Config\Database::connect();
        return [
            'web_sessions_today' => $db->query("SELECT COUNT(DISTINCT session_id) c FROM ai_chat_history WHERE source='web' AND DATE(created_at)=CURDATE()")->getRow()->c,
            'wa_sessions_today'  => $db->query("SELECT COUNT(DISTINCT session_id) c FROM ai_chat_history WHERE source='whatsapp' AND DATE(created_at)=CURDATE()")->getRow()->c,
            'total_messages_today' => $db->query("SELECT COUNT(*) c FROM ai_chat_history WHERE DATE(created_at)=CURDATE()")->getRow()->c,
        ];
    }
}