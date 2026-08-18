<?php
namespace App\Models;

use CodeIgniter\Model;

class ChecklistTemplateModel extends Model
{
    protected $table = 'ci_checklist_templates';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'id',
        'company_id',
        'nama_template',
        'deskripsi',
        'customer_id',
        'rental_id',
        'is_default',
        'is_active',
        'created_at',
        'updated_at'
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}
