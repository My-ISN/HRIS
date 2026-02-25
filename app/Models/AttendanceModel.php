<?php

namespace App\Models;

use CodeIgniter\Model;

class AttendanceModel extends Model
{
    protected $table = 'ci_attendance'; // Nama tabel di database
    protected $primaryKey = 'id'; // Primary key-nya

    protected $allowedFields = [
        'user_id',
        'date',
        'clock_in',
        'clock_out',
        'created_at',
        'updated_at',
    ];

    protected $useTimestamps = true; // Otomatis isi created_at & updated_at
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}
