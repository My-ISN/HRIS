<?php
namespace App\Models;

use CodeIgniter\Model;

class LaptopInspectionDetailModel extends Model
{
    protected $table = 'ci_laptop_inspection_details';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'id',
        'inspection_id',
        'indicator_id',
        'nama_indikator',
        'kategori',
        'status_hasil',
        'catatan_temuan',
        'created_at'
    ];
}
