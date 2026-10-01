<?php

namespace App\Models;

use CodeIgniter\Model;

class RentalModel extends Model
{
    protected $table            = 'ci_rentals';
    protected $primaryKey       = 'rental_id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';

    // kolom‐kolom yang boleh diisi via insert/update
    protected $allowedFields = [
        'renter_id',
        'invoice_number',
        'invoice_date',
        'invoice_due_date',
        'file_ktp',
        'status',
        'notes',
        'provinsi_ktp',
        'total_laptop',
        'laptop_id',
        'barcode',
        'jenis_sewa',
        'kabupaten_ktp',
        'kecamatan_ktp',
        'desa_ktp',
        'nama_pribadi',
        'provinsi_current',
        'kabupaten_current',
        'kecamatan_current',
        'desa_current',
        'whatsapp',
        'nik_pribadi',
        'nama_perusahaan',
        'npwp',
        'file_npwp',
        'file_po',
        'domisili',
        'file_ktp_pimpinan',
        'foto_jaminan1',
        'foto_jaminan2',
        'foto_jaminan3',
        'foto_jaminan4',
        'jaminan_tambahan',
        'payment_status',
        'progress_day',
        'lama_sewa',
        'harga_harian',
        'biaya_kirim',
        'tipe_pengiriman',
        'status_pembayaran',
        'jumlah_dibayar',
        'status_denda',
        'status_approve',
        'gdrive_folder_id',
        'gdrive_ktp_id',
        'gdrive_npwp_id',
        'gdrive_po_id',
        'gdrive_domisili_id',
        'gdrive_jaminan1_id',
        'gdrive_jaminan2_id',
        'gdrive_jaminan3_id',
        'metode_pembayaran',
        'flip_bill_id',
        'emergency_contact_number',
        'reminder_expiry_sent',
        'nama_bank',
        'nomor_rekening',
        'nama_rekening',
        'jumlah_deposit',
        'status_deposit',
        'potong_deposit_ongkir',
        'accessories',
        'jabatan',
        'laptop_cadangan',
        'stok',
        'foto_pengembalian_client',
        'gdrive_foto_pengembalian_id',
        'foto_tiba_gudang',
        'gdrive_foto_tiba_gudang_id',
        'rak',
        'kurir_id',
        'kesesuaian_admin',
        'masukan_admin',
    ];
    // otomatis kelola timestamp created_at & updated_at
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    // (opsional) soft delete jika ingin
    // protected $useSoftDeletes = true;
    // protected $deletedField  = 'deleted_at';
}
