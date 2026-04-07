<?php

namespace App\Models;

use CodeIgniter\Model;

class NoteShareModel extends Model
{
    protected $table            = 'ci_note_share';
    protected $primaryKey       = 'id';
    protected $allowedFields    = ['note_id', 'user_id', 'shared_by', 'created_at'];

    protected $useAutoIncrement = true;
    protected $createdField     = 'created_at';

    protected $validationRules = [
        'note_id' => 'required|integer',
        'user_id' => 'required|integer',
        'shared_by' => 'required|integer',
    ];

    protected $validationMessages = [
        'note_id' => [
            'required' => 'Note ID harus ada',
            'integer' => 'Note ID harus berupa angka',
        ],
        'user_id' => [
            'required' => 'User ID harus ada',
            'integer' => 'User ID harus berupa angka',
        ],
        'shared_by' => [
            'required' => 'Shared By harus ada',
            'integer' => 'Shared By harus berupa angka',
        ],
    ];

    /**
     * Share note ke user
     */
    public function shareNote(int $noteId, int $userId, int $sharedBy): bool
    {
        return $this->insert([
            'note_id' => $noteId,
            'user_id' => $userId,
            'shared_by' => $sharedBy,
        ]) !== false;
    }

    /**
     * Get users yang note ini di-share ke
     */
    public function getSharedUsers(int $noteId)
    {
        return $this->where('note_id', $noteId)
            ->findColumn('user_id');
    }

    /**
     * Check apakah note sudah di-share ke user ini
     */
    public function isSharedWith(int $noteId, int $userId): bool
    {
        return $this->where('note_id', $noteId)
            ->where('user_id', $userId)
            ->first() !== null;
    }
}
