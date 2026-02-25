<?php

namespace App\Models;

use CodeIgniter\Model;

class UserlogsModel extends Model
{
    protected $table = 'ci_user_activity_logs'; // nama baru tabel kamu
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'user_id',
        'action',
        'table_name',
        'record_id',
        'description',
        'created_at'
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
}
