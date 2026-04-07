<?php

namespace App\Models;

use CodeIgniter\Model;

class LaptoppriceModel extends Model
{
    protected $table = 'mas_harga';
    protected $primaryKey = 'id';

    // Updated fields based on the IstanaKomputer table
    protected $allowedFields = ['kode_harga', 'nama_group', 'nama_harga', 'nama_harga2', 'harga'];
    protected $validationRules = [];
    protected $validationMessages = [];
    protected $skipValidation = false;
}