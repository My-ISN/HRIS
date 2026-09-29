<?php

namespace App\Models;

use CodeIgniter\Model;

class RentalReviewsModel extends Model
{
    protected $table            = 'rental_reviews';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';

    protected $allowedFields = [
        'nama_penyewa',
        'no_hp',
        'rating_kurir',
        'ulasan_kurir',
        'rating_laptop',
        'ulasan_laptop',
        'saran',
        'rekomendasi',
        'kesesuaian_admin',
        'masukan_admin',
        'created_at',
    ];
}
