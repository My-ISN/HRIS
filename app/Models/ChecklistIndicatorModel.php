<?php
namespace App\Models;

use CodeIgniter\Model;

class ChecklistIndicatorModel extends Model
{
    protected $table = 'ci_checklist_indicators';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'id',
        'company_id',
        'nama_indikator',
        'kategori',
        'tipe_input',
        'deskripsi',
        'is_active',
        'created_at',
        'updated_at'
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}
