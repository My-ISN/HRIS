<?php

namespace App\Models;

use CodeIgniter\Model;

class NotesModel extends Model
{
    protected $table = 'ci_notes';
    protected $primaryKey = 'note_id';
    protected $allowedFields = ['title', 'text', 'color', 'is_pinned', 'created_by', 'updated_by'];
    protected $skipValidation = false;

    // Aturan validasi sesuai struktur DB
    protected $validationRules = [
        'title' => 'max_length[255]',
        'text'  => 'required',
        'color' => 'max_length[20]',
        'is_pinned' => 'in_list[0,1]',
        'created_by' => 'required|integer',
    ];

    protected $validationMessages = [
        'title' => [
            'max_length' => 'Judul maksimal 255 karakter',
        ],
        'text' => [
            'required' => 'Isi catatan tidak boleh kosong',
        ],
        'created_by' => [
            'required' => 'User ID harus ada',
        ],
    ];

    // Timestamps - sesuai DB
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $dateFormat    = 'datetime';

    /**
     * Simpan atau update catatan
     */
    public function saveNote(array $data): bool
    {
        // Set default values untuk field yang tidak diisi
        if (!isset($data['color'])) {
            $data['color'] = '#ffffff';
        }
        if (!isset($data['is_pinned'])) {
            $data['is_pinned'] = 0;
        }
        if (!isset($data['updated_by'])) {
            $data['updated_by'] = 0;
        }

        if (isset($data['note_id']) && $data['note_id'] != '') {
            return $this->update($data['note_id'], $data);
        }
        return $this->insert($data) !== false;
    }

    /**
     * Override insert untuk pastikan default values sesuai DB
     */
    public function insert($data = null, bool $returnID = true)
    {
        // Handle array of inserts
        if (is_array($data) && isset($data[0]) && is_array($data[0])) {
            foreach ($data as &$row) {
                if (!isset($row['color'])) {
                    $row['color'] = '#ffffff';
                }
                if (!isset($row['is_pinned'])) {
                    $row['is_pinned'] = 0;
                }
                if (!isset($row['updated_by'])) {
                    $row['updated_by'] = 0;
                }
            }
        } else {
            // Single insert
            if (!isset($data['color'])) {
                $data['color'] = '#ffffff';
            }
            if (!isset($data['is_pinned'])) {
                $data['is_pinned'] = 0;
            }
            if (!isset($data['updated_by'])) {
                $data['updated_by'] = 0;
            }
        }
        return parent::insert($data, $returnID);
    }

    /**
     * Toggle pin status catatan
     */
    public function togglePin(int $noteId): bool
    {
        $note = $this->find($noteId);
        if (!$note) {
            return false;
        }

        $newStatus = $note['is_pinned'] == 1 ? 0 : 1;
        return $this->update($noteId, ['is_pinned' => $newStatus]);
    }

    /**
     * Get catatan berdasarkan user
     */
    public function getNotesByUser(int $userId)
    {
        return $this->where('created_by', $userId)
            ->orderBy('is_pinned', 'DESC')
            ->orderBy('created_at', 'DESC')
            ->findAll();
    }

    /**
     * Get catatan yang di-pin
     */
    public function getPinnedNotes(int $userId)
    {
        return $this->where('created_by', $userId)
            ->where('is_pinned', 1)
            ->orderBy('created_at', 'DESC')
            ->findAll();
    }
}
