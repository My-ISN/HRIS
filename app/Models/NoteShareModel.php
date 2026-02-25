<?php

namespace App\Models;

use CodeIgniter\Model;

class NoteShareModel extends Model
{
    protected $table            = 'ci_note_share';
    protected $primaryKey       = 'id';
    protected $allowedFields    = ['note_id', 'user_id', 'created_at', 'shared_by'];

    protected $useAutoIncrement = true;
    protected $createdField     = 'created_at';
}
