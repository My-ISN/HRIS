<?php
namespace App\Models;

use CodeIgniter\Model;

class LaptopInspectionModel extends Model
{
    protected $table = 'ci_laptop_inspections';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'id',
        'company_id',
        'unit_id',
        'barcode',
        'rental_id',
        'template_id',
        'nama_template',
        'nama_proyek',
        'inspected_by_user_id',
        'inspected_by_name',
        'overall_status',
        'kondisi_unit_setelah',
        'catatan_umum',
        'inspection_date',
        'created_at',
        'updated_at'
    ];
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}
