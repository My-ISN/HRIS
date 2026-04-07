<?php
namespace App\Models;
use CodeIgniter\Model;

class RentalAccessoryModel extends Model
{
    protected $table      = 'ci_rental_accessories';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'company_id', 'kode', 'nama', 'harga_sewa',
        'deskripsi', 'is_published', 'created_at', 'updated_at',
    ];
    protected $validationRules    = [];
    protected $validationMessages = [];
    protected $skipValidation     = false;
}
