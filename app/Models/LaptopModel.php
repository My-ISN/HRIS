<?php

namespace App\Models;

use CodeIgniter\Model;

class LaptopModel extends Model
{
    protected $table = 'ci_mas_laptop';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'id',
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
}
