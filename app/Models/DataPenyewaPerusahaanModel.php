<?php

namespace App\Models;

use CodeIgniter\Model;

class DataPenyewaPerusahaanModel extends Model
{
    protected $table = 'data_penyewa_perusahaan';
    protected $primaryKey = 'id';
    protected $allowedFields = [
        'id_customer',
        'nama_instansi',
        'alamat_instansi',
        'nama_penanggung_jawab',
        'no_telpon',
        'NIK',
        'jumlah_unit',
        'kode_laptop',
        'kode_kelengkapan',
        'keperluan',
        'tanggal_sewa',
        'tanggal_selesai',
        'tanggal_kirim',
        'kelengkapan',
        'harga_sewa',
        'jaminan',
        'foto_PO',
        'foto_identitas',
        'foto_NPWP_instansi',
        'tau_dari',
        'lama_sewa',
        'status',
        'status_approve',
        'status_pembayaran',
        'jenis',
        'rak',
        'selisih',
        'lokasi',
        'gambar',
        'jaminan2',
        'jaminan3',
        'created_at',
        'status_denda'
    ];

    protected $useTimestamps = false;
}
