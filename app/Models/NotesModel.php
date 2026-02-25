<?php

namespace App\Models;

use CodeIgniter\Model;

class NotesModel extends Model
{
    protected $table = 'ci_notes';
    protected $primaryKey = 'note_id';
    protected $allowedFields = ['title', 'text', 'created_by', 'updated_by'];

    // Aturan validasi (sesuaikan dengan kebutuhan)
    protected $validationRules = [
        'title' => 'max_length[255]',
        'text'  => 'required',
    ];

    // Jika ingin menggunakan timestamps (pastikan field created_at dan updated_at ada di tabel)
    // protected $useTimestamps = true;
    // protected $createdField  = 'created_at';
    // protected $updatedField  = 'updated_at';
}
