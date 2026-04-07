<?php

namespace App\Models;

use CodeIgniter\Model;

class LaptopModel extends Model
{
    protected $table = 'ci_mas_laptop';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'id',
        'kode_laptop',
        'nama_laptop',
        'ram',
        'hardisk',
        'procesor',
        'catatan',
        'kode_pengecekan',
        'kondisi',
        'uid',
        'gambar'
    ];



    protected $useTimestamps = false;

    public function search($keyword)
    {
        return $this->table('ci_mas_laptop')
            ->like('kode_laptop', $keyword)
            ->orLike('nama_laptop', $keyword)
            ->orLike('kondisi', $keyword);
    }

    public function getLaptopWithPrice()
    {
        $db = \Config\Database::connect();
        return $db->table('ci_mas_laptop')
            ->select('ci_mas_laptop.*, mas_harga.harga')
            ->join('mas_harga', 'mas_harga.kode_harga = ci_mas_laptop.kode_pengecekan', 'left')
            ->orderBy('ci_mas_laptop.kode_laptop', 'ASC')
            ->get()->getResultArray();
    }
}
