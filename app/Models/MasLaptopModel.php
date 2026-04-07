<?php

namespace App\Models;

use CodeIgniter\Model;

class MasLaptopModel extends Model
{
    protected $table = 'mas_laptop';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'id',
        'kode_laptop',
        'nama_laptop',
        'ram',
        'hardisk',
        'procesor',
        'stok',
        'catatan',
        'kode_pengecekan',
        'kondisi',
        'price_group',
        'uid',
        'gambar'
    ];

    protected $useTimestamps = false;

    public function get_all_laptops()
    {
        return $this->findAll();
    }
}
