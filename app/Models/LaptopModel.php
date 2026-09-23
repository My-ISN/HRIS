<?php

namespace App\Models;

use CodeIgniter\Model;

class LaptopModel extends Model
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

    public function search($keyword)
    {
        return $this->table('mas_laptop')
            ->like('kode_laptop', $keyword)
            ->orLike('nama_laptop', $keyword)
            ->orLike('kondisi', $keyword);
    }

    public function getLaptopWithPrice()
    {
        $db = \Config\Database::connect();
        \App\Libraries\PriceTiers::ensureColumn();
        // Harga tampilan = harga 'semua'/'pribadi' (harga khusus perusahaan tidak dipakai sebagai harga awal)
        $sql = "SELECT ml.*,
                  (SELECT mh.harga
                   FROM mas_harga mh
                   WHERE mh.nama_group = ml.price_group
                     AND mh.jenis_harga IN ('semua', 'pribadi')
                     AND mh.satuan = 'hari'
                   ORDER BY CAST(mh.nama_harga AS UNSIGNED) ASC, (mh.jenis_harga = 'pribadi') DESC
                   LIMIT 1) AS harga
                FROM mas_laptop ml
                ORDER BY ml.kode_laptop ASC";
        $query = $db->query($sql);
        return $query ? $query->getResultArray() : [];
    }
}
