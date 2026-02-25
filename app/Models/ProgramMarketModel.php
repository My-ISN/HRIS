<?php

namespace App\Models;

use CodeIgniter\Model;

class ProgramMarketModel extends Model
{
    protected $table      = 'ci_program_diskon';
    protected $primaryKey = 'id';

    protected $allowedFields = [
        'nama_program',
        'kode_voucher',
        'presentase_diskon',
        'potongan_max',
        'minimum_transaksi',
        'tanggal_mulai',
        'tanggal_berakhir',
        'jumlah_kuota',
        'digunakan',
        'status',
        'jenis_diskon',
        'deskripsi'
    ];

    protected $useTimestamps = false;
}