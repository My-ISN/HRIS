<?php namespace App\Models;

use CodeIgniter\Model;

class PenyewaModel extends Model
{
    protected $table = 'data_penyewa_pribadi';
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
	  'no_invoice',
	  'lama_sewa',
	  'status',
	  'jenis',
	  'selisih',
	  'lokasi',
	  'gambar',
    ];
    
    protected $useTimestamps = false;
}