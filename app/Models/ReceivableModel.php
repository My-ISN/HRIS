<?php
namespace App\Models;

use CodeIgniter\Model;

class ReceivableModel extends Model {
    protected $table = 'ci_visitors'; // Sesuaikan dengan nama tabel
    protected $primaryKey = 'receivable_id';
    protected $allowedFields = [
        'company_id', 
        'nama', 
        'jatuh_tempo', 
        'keterangan', 
        'status', 
        'gambar', 
        'history', 
        'created_by', 
        'created_at'
    ];
}